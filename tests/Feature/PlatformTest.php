<?php

use App\Models\ActivityLog;
use App\Models\Inquiry;
use App\Models\Listing;
use App\Models\ListingPhoto;
use App\Models\User;
use App\Services\PhotoRehoster;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

it('distinguishes external gallery links from uploads and stops showing them on claim', function () {
    $listing = Listing::factory()->create([
        'status' => 'approved', 'source' => 'osm', 'osm_id' => 'way/1099472752',
    ]);
    $listingUrl = '/api/listings/'.$listing->id;
    $this->getJson('/api/listings?with_photos=1')->assertOk()->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.photos', [])->assertJsonPath('data.0.photo_previews', [])
        ->assertJsonPath('data.0.photo_gallery.url', config('place_galleries')['way/1099472752']['url']);
    $this->getJson($listingUrl)->assertJsonPath('data.photo_gallery.label', 'View photo on Google Maps (Jan 2023)');
    $listing->forceFill(['source' => 'owner'])->save();
    $this->getJson($listingUrl)->assertJsonPath('data.photo_gallery', null);
    $this->getJson('/api/listings?with_photos=1')->assertJsonPath('meta.total', 0);
});

it('hides a mismatched directory Facebook page without suppressing an updated owner link', function () {
    $listing = Listing::factory()->create([
        'status' => 'approved', 'source' => 'osm', 'osm_id' => 'way/542683848',
        'facebook_url' => 'https://www.facebook.com/61575035001523',
    ]);
    $this->getJson('/api/listings/'.$listing->id)->assertJsonPath('data.facebook_url', null);
    $listing->update(['facebook_url' => 'https://www.facebook.com/example']);
    $this->getJson('/api/listings/'.$listing->id)->assertJsonPath('data.facebook_url', $listing->facebook_url);
});

it('filters by photo availability without mixing source previews with owner uploads', function () {
    $osm = ['source' => 'osm', 'status' => 'approved'];
    $hub = Listing::factory()->create($osm + ['osm_id' => 'way/477315497', 'name' => 'Davao Hub Dormitel']);
    Listing::factory()->create($osm + ['osm_id' => 'node/477315497', 'name' => $hub->name]);
    Listing::factory()->create(['source' => 'osm', 'status' => 'pending', 'osm_id' => 'node/3339875262']);
    $owner = Listing::factory()->create(['status' => 'approved']);
    $owner->photos()->create(['url' => 'https://example.org/owner.jpg', 'sort' => 1]);

    $this->getJson('/api/listings?with_photos=1')->assertOk()->assertJsonPath('meta.total', 2)
        ->assertJsonPath('data.0.photos.0.url', 'https://example.org/owner.jpg')
        ->assertJsonPath('data.1.id', $hub->id)->assertJsonPath('data.1.photos', [])
        ->assertJsonPath('data.1.photo_previews.0.source', 'https://davaohubbnb.com/');
    $this->getJson('/api/listings?with_photos=1&q=Davao+Hub')->assertJsonPath('meta.total', 1);
    $this->getJson('/api/listings?with_photos=invalid')->assertUnprocessable();
    $this->getJson('/api/listings/'.$hub->id)->assertJsonPath('data.photo_previews.0.source', 'https://davaohubbnb.com/');

    $hub->forceFill(['source' => 'owner'])->save();
    $this->getJson('/api/listings/'.$hub->id)->assertJsonPath('data.photo_previews', []);
    $this->getJson('/api/listings?with_photos=1')->assertJsonPath('meta.total', 1);
});

it('keeps saved map results private, filtered and paginated before returning them', function () {
    $anna = User::factory()->create();
    $ben = User::factory()->create();
    $places = Listing::factory()->count(3)->create(['status' => 'approved', 'rooms_available' => 1]);
    $hidden = Listing::factory()->create(['status' => 'pending', 'rooms_available' => 1]);
    $full = Listing::factory()->create(['status' => 'approved', 'rooms_available' => 0]);
    $anna->favorites()->attach([$places[0]->id, $places[1]->id, $hidden->id, $full->id]);
    $ben->favorites()->attach($places[2]->id);
    $url = '/api/listings?saved=1&available=1&per_page=1';

    $this->getJson($url)->assertUnauthorized();
    Sanctum::actingAs($anna);
    $this->getJson($url)->assertOk()->assertJsonPath('meta.total', 2)
        ->assertJsonPath('data.0.id', $places[1]->id)->assertHeader('Cache-Control', 'no-store, private');
    $this->getJson($url.'&page=2')->assertJsonPath('data.0.id', $places[0]->id);
    $this->getJson($url.'&page=0')->assertUnprocessable();
    Sanctum::actingAs($ben);
    $this->getJson($url)->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.id', $places[2]->id);
});

// ---- reviews ----

it('requires reviewers to confirm they stayed, and marks reviews from people who contacted the place', function () {
    $listing = Listing::factory()->create(['status' => 'approved']);
    $student = User::factory()->create(['role' => 'student']);
    Sanctum::actingAs($student);

    $this->postJson("/api/listings/{$listing->id}/reviews", ['rating' => 5])->assertStatus(422);
    $this->postJson("/api/listings/{$listing->id}/reviews", ['rating' => 5, 'stayed' => true])->assertCreated();
    expect($listing->reviews()->first()->verified)->toBeFalse();

    $inquiry = new Inquiry(['name' => 'S', 'phone' => '09171234567', 'message' => 'Is it open?']);
    $inquiry->listing_id = $listing->id;
    $inquiry->user_id = $student->id;
    $inquiry->save();

    $this->postJson("/api/listings/{$listing->id}/reviews", ['rating' => 4, 'stayed' => true])->assertCreated();
    expect($listing->reviews()->first()->verified)->toBeTrue();

    $this->getJson("/api/listings/{$listing->id}")->assertJsonPath('data.reviews.0.verified', true);
});

// ---- photos ----

it('only downloads photos from public https addresses', function () {
    $r = app(PhotoRehoster::class);

    expect($r->isSafeUrl('http://93.184.216.34/a.png'))->toBeFalse()      // not https
        ->and($r->isSafeUrl('https://127.0.0.1/a.png'))->toBeFalse()       // loopback
        ->and($r->isSafeUrl('https://192.168.1.10/a.png'))->toBeFalse()    // private network
        ->and($r->isSafeUrl('https://169.254.169.254/latest'))->toBeFalse() // cloud metadata
        ->and($r->isSafeUrl('https://93.184.216.34:8080/a.png'))->toBeFalse() // odd port
        ->and($r->isSafeUrl('https://93.184.216.34/a.png'))->toBeTrue();
});

it('copies a linked photo onto our storage, and refuses files that are not images', function () {
    Storage::fake('public');
    $listing = Listing::factory()->create();
    $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==');

    Http::fake([
        'https://93.184.216.34/ok.png' => Http::response($png, 200, ['Content-Type' => 'image/png']),
        'https://93.184.216.34/page.html' => Http::response('<html>nope</html>', 200),
    ]);

    $good = $listing->photos()->create(['url' => 'https://93.184.216.34/ok.png', 'sort' => 1]);
    $bad = $listing->photos()->create(['url' => 'https://93.184.216.34/page.html', 'sort' => 2]);

    expect(app(PhotoRehoster::class)->rehost($good))->toBeTrue()
        ->and(app(PhotoRehoster::class)->rehost($bad))->toBeFalse();

    $good->refresh();
    expect($good->url)->toBeNull();
    Storage::disk('public')->assertExists($good->path);
    expect($bad->fresh()->url)->toBe('https://93.184.216.34/page.html'); // link kept
});

// ---- shortlist ----

it('can load exactly the places in a shared shortlist', function () {
    $a = Listing::factory()->create(['status' => 'approved']);
    $b = Listing::factory()->create(['status' => 'approved']);
    Listing::factory()->create(['status' => 'approved']);

    $res = $this->getJson("/api/listings?ids[]={$a->id}&ids[]={$b->id}")->assertOk();

    expect(collect($res->json('data'))->pluck('id')->sort()->values()->all())->toBe([$a->id, $b->id]);
});

// ---- cache ----

it('shows a newly approved place right away even though searches are cached', function () {
    $this->getJson('/api/listings')->assertJsonCount(0, 'data');
    $this->getJson('/api/listings')->assertJsonCount(0, 'data'); // now served from cache

    Listing::factory()->create(['status' => 'approved']);

    $this->getJson('/api/listings')->assertJsonCount(1, 'data');
});

// ---- admin overview + audit trail ----

it('shows admins what needs attention and records who decided what', function () {
    $admin = User::factory()->create(['role' => 'admin', 'name' => 'Ada Admin']);
    $pending = Listing::factory()->create(['status' => 'pending']);

    Sanctum::actingAs($admin);
    $this->getJson('/api/admin/overview')->assertOk()->assertJsonPath('needs_attention.pending_listings', 1);

    $this->patchJson("/api/admin/listings/{$pending->id}/status", ['status' => 'approved'])->assertOk();

    expect(ActivityLog::first())->action->toBe('listing.approved')->user_id->toBe($admin->id);
    $this->getJson('/api/admin/activity')->assertJsonPath('data.0.who', 'Ada Admin');

    Sanctum::actingAs(User::factory()->create(['role' => 'owner']));
    $this->getJson('/api/admin/overview')->assertForbidden();
});

// ---- security ----

it('stops guessing passwords: a locked account rejects the correct password too', function () {
    $user = User::factory()->create(['password' => 'rightpassword1']);

    foreach (range(1, 5) as $i) {
        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'wrong'])->assertStatus(422);
    }
    $res = $this->postJson('/api/login', ['email' => $user->email, 'password' => 'rightpassword1']);

    $res->assertStatus(422);
    expect($res->json('errors.email.0'))->toContain('Too many failed attempts');
});

it('lets a login succeed again after earlier wrong guesses below the limit', function () {
    $user = User::factory()->create(['password' => 'rightpassword1']);

    $this->postJson('/api/login', ['email' => $user->email, 'password' => 'wrong'])->assertStatus(422);
    $this->postJson('/api/login', ['email' => $user->email, 'password' => 'rightpassword1'])->assertOk();
});

it('sets security headers, with a content policy on pages', function () {
    $page = $this->get('/');
    $page->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeader('X-Frame-Options', 'DENY');
    expect($page->headers->get('Content-Security-Policy'))->toContain("frame-ancestors 'none'");

    $this->getJson('/api/schools')->assertHeader('X-Content-Type-Options', 'nosniff');
});

it('gives login tokens a lifetime', function () {
    expect(config('sanctum.expiration'))->toBeGreaterThan(0);
});
