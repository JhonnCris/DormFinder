<?php

use App\Models\Listing;
use App\Models\Report;
use App\Models\User;
use App\Notifications\NewInquiry;
use App\Notifications\PriceReminder;
use App\Services\OsmDormImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Http\UploadedFile;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

function payload(array $over = []): array
{
    return $over + [
        'name' => 'Maria Boarding House', 'type' => 'boarding_house', 'gender_policy' => 'any',
        'address' => 'Roxas Ave, Davao City', 'lat' => 7.07, 'lng' => 125.61,
        'price_min' => 2500, 'rooms_available' => 3, 'contact_phone' => '09171234567',
    ];
}

it('registers only student or owner accounts', function () {
    $this->postJson('/api/register', ['name' => 'A', 'email' => 'a@x.test', 'password' => 'password1', 'role' => 'admin'])
        ->assertStatus(422);
    $this->postJson('/api/register', ['name' => 'A', 'email' => 'a@x.test', 'password' => 'password1', 'role' => 'owner'])
        ->assertCreated()->assertJsonStructure(['token', 'user']);
});

it('keeps a new listing hidden until an admin approves it', function () {
    $owner = User::factory()->create(['role' => 'owner']);
    $admin = User::factory()->create(['role' => 'admin']);

    Sanctum::actingAs($owner);
    $id = $this->postJson('/api/listings', payload())->assertCreated()->json('data.id');

    $this->getJson("/api/listings/$id")->assertOk(); // the owner can still see it

    Sanctum::actingAs(User::factory()->create(['role' => 'student']));
    $this->getJson('/api/listings')->assertJsonCount(0, 'data');
    $this->getJson("/api/listings/$id")->assertNotFound();

    Sanctum::actingAs($admin);
    $this->patchJson("/api/admin/listings/$id/status", ['status' => 'approved'])->assertOk();

    $this->getJson('/api/listings')->assertJsonCount(1, 'data');
    $this->getJson("/api/listings/$id")->assertOk()->assertJsonPath('data.claimed', true);
});

it('rejects pins outside the Davao Region and students posting', function () {
    Sanctum::actingAs(User::factory()->create(['role' => 'owner']));
    $this->postJson('/api/listings', payload(['lat' => 14.6, 'lng' => 121.0]))->assertStatus(422);

    Sanctum::actingAs(User::factory()->create(['role' => 'student']));
    $this->postJson('/api/listings', payload())->assertForbidden();
});

it('stops owners editing another owners listing', function () {
    $listing = Listing::factory()->create();
    Sanctum::actingAs(User::factory()->create(['role' => 'owner']));

    $this->putJson("/api/listings/{$listing->id}", payload())->assertForbidden();
});

it('accepts photo links over https only', function () {
    Sanctum::actingAs(User::factory()->create(['role' => 'owner']));

    $this->postJson('/api/listings', payload(['photo_urls' => ['http://x.test/a.jpg']]))->assertStatus(422);

    $res = $this->postJson('/api/listings', payload(['photo_urls' => ['https://x.test/a.jpg']]))->assertCreated();
    expect($res->json('data.photos.0.url'))->toBe('https://x.test/a.jpg');
});

it('limits a new listing to six photos across uploads and links', function () {
    Sanctum::actingAs(User::factory()->create(['role' => 'owner']));

    $this->post('/api/listings', payload([
        'photo_urls' => collect(range(1, 6))->map(fn ($i) => "https://images.test/$i.jpg")->all(),
        'photos' => [UploadedFile::fake()->create('extra.jpg', 10, 'image/jpeg')],
    ]), ['Accept' => 'application/json'])
        ->assertStatus(422)
        ->assertJsonValidationErrors('photos');

    expect(Listing::count())->toBe(0);
});

it('lets students review once, favorite, and report, but not review their own place', function () {
    $listing = Listing::factory()->create(['status' => 'approved']);
    $student = User::factory()->create(['role' => 'student']);

    Sanctum::actingAs($student);
    $this->postJson("/api/listings/{$listing->id}/reviews", ['rating' => 4, 'stayed' => true])->assertCreated();
    $this->postJson("/api/listings/{$listing->id}/reviews", ['rating' => 2, 'comment' => 'changed', 'stayed' => true])->assertCreated();
    expect($listing->reviews()->count())->toBe(1)->and($listing->reviews()->first()->rating)->toBe(2);

    $this->postJson("/api/listings/{$listing->id}/favorite")->assertJson(['favorited' => true]);
    $this->postJson("/api/listings/{$listing->id}/favorite")->assertJson(['favorited' => false]);
    $this->postJson("/api/listings/{$listing->id}/reports", ['reason' => 'wrong_price'])->assertCreated();

    Sanctum::actingAs($listing->owner);
    $this->postJson("/api/listings/{$listing->id}/reviews", ['rating' => 5, 'stayed' => true])->assertForbidden();
});

it('notifies the owner of a guest inquiry and ignores honeypot spam', function () {
    Notification::fake();
    $listing = Listing::factory()->create(['status' => 'approved']);
    $body = ['name' => 'Ana', 'phone' => '0917 123 4567', 'message' => 'Is a room open?'];

    $this->postJson("/api/listings/{$listing->id}/inquiries", $body)->assertCreated();
    Notification::assertSentTo($listing->owner, NewInquiry::class);

    $this->postJson("/api/listings/{$listing->id}/inquiries", $body + ['website' => 'spam.test'])->assertCreated();
    Notification::assertCount(1);
});

it('hands an unclaimed place to the person who claimed it, after admin approval', function () {
    $importer = app(OsmDormImporter::class);
    $importer->import($importer->snapshot());
    $place = Listing::where('source', 'osm')->first();
    $student = User::factory()->create(['role' => 'student']);
    $admin = User::factory()->create(['role' => 'admin']);

    Sanctum::actingAs($student);
    $this->postJson("/api/listings/{$place->id}/reports", ['reason' => 'claim', 'message' => 'Mine'])->assertCreated();
    $report = Report::first();
    $this->postJson("/api/admin/reports/{$report->id}/approve-claim")->assertForbidden();

    Sanctum::actingAs($admin);
    $this->postJson("/api/admin/reports/{$report->id}/approve-claim")->assertOk();

    expect($place->fresh())->source->toBe('owner')->user_id->toBe($student->id)
        ->and($student->fresh()->role)->toBe('owner');
    $this->postJson("/api/admin/reports/{$report->id}/approve-claim")->assertStatus(422);
});

it('only reminds real owners about stale prices', function () {
    Notification::fake();
    $stale = Listing::factory()->create(['status' => 'approved', 'price_confirmed_at' => now()->subDays(90)]);
    Listing::factory()->create(['status' => 'approved', 'source' => 'osm', 'price_min' => null]);

    $this->artisan('listings:remind-stale')->assertSuccessful();

    Notification::assertSentTo($stale->owner, PriceReminder::class);
    Notification::assertCount(1);
});

it('removes duplicate OpenStreetMap entries for the same building', function () {
    $importer = app(OsmDormImporter::class);
    $mk = fn ($id, $name, $lat) => $importer->transform(['type' => 'node', 'id' => $id, 'lat' => $lat, 'lon' => 125.61, 'tags' => ['name' => $name]]);

    $rows = $importer->dedupe([
        $mk(1, 'Saint Anne Dormitory', 7.0738),
        $mk(2, "Saint Anne's Dormitory", 7.07381),
        $mk(3, "Saint Anne's Dormitory", 7.09),
    ]);

    expect($rows)->toHaveCount(2);
});
