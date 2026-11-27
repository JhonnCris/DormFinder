<?php

use App\Models\Listing;
use App\Models\Report;
use App\Models\Suggestion;
use App\Models\User;
use App\Services\OsmDormImporter;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

function unclaimed(): Listing
{
    return Listing::factory()->create([
        'status' => 'approved', 'source' => 'osm', 'price_min' => null, 'rooms_available' => null,
        'contact_phone' => null, 'price_confirmed_at' => null,
    ]);
}

// ---- community suggestions ----

it('applies an approved price and photo suggestion to an unclaimed place', function () {
    $place = unclaimed();
    $student = User::factory()->create(['role' => 'student']);
    $admin = User::factory()->create(['role' => 'admin']);

    Sanctum::actingAs($student);
    $this->postJson("/api/listings/{$place->id}/suggestions", [
        'price_min' => 3200, 'rooms_available' => 2, 'photo_url' => 'https://x.test/a.jpg', 'photo_credit' => 'Ana',
    ])->assertCreated();
    expect($place->fresh()->price_min)->toBeNull(); // nothing changes before review

    Sanctum::actingAs($admin);
    $id = Suggestion::first()->id;
    $this->postJson("/api/admin/suggestions/$id/approve")->assertOk();

    $place->refresh();
    expect($place->price_min)->toBe(3200)->and($place->price_source)->toBe('community')
        ->and($place->photos()->first()->credit)->toBe('Ana');
    $this->postJson("/api/admin/suggestions/$id/approve")->assertStatus(422);
});

it('rejects empty, non-https and claimed-place suggestions, and non-admin review', function () {
    $student = User::factory()->create(['role' => 'student']);
    Sanctum::actingAs($student);

    $place = unclaimed();
    $this->postJson("/api/listings/{$place->id}/suggestions", ['note' => 'just chatting'])->assertStatus(422);
    $this->postJson("/api/listings/{$place->id}/suggestions", ['photo_url' => 'http://x.test/a.jpg'])->assertStatus(422);

    $owned = Listing::factory()->create(['status' => 'approved']);
    $this->postJson("/api/listings/{$owned->id}/suggestions", ['price_min' => 1000])->assertStatus(422);

    $this->getJson('/api/admin/suggestions')->assertForbidden();
});

it('bulk-adds details from a CSV and skips claimed places', function () {
    $place = unclaimed();
    $owned = Listing::factory()->create(['status' => 'approved', 'price_min' => 5000]);
    $csv = tempnam(sys_get_temp_dir(), 'csv');
    file_put_contents($csv, "id,price_min,price_max,rooms,phone\n{$place->id},\"P2,500\",3000,4,0917 111 2222\n{$owned->id},1000,,,\n");

    $this->artisan('listings:import-csv', ['file' => $csv])->assertSuccessful();

    expect($place->fresh())->price_min->toBe(2500)->price_max->toBe(3000)->rooms_available->toBe(4)
        ->and($owned->fresh()->price_min)->toBe(5000);
});

// ---- trust ----

it('lets only admins verify an owner-run place', function () {
    $place = Listing::factory()->create(['status' => 'approved']);

    Sanctum::actingAs(User::factory()->create(['role' => 'owner']));
    $this->patchJson("/api/admin/listings/{$place->id}/verify", ['verified' => true])->assertForbidden();

    Sanctum::actingAs(User::factory()->create(['role' => 'admin']));
    $this->patchJson("/api/admin/listings/{$place->id}/verify", ['verified' => true])->assertOk()->assertJsonPath('data.verified', true);
    $this->patchJson("/api/admin/listings/" . unclaimed()->id . "/verify", ['verified' => true])->assertStatus(422);
});

it('starts a claimed place as verified', function () {
    $importer = app(OsmDormImporter::class);
    $importer->import($importer->snapshot());
    $place = Listing::where('source', 'osm')->first();
    $student = User::factory()->create(['role' => 'student']);

    Sanctum::actingAs($student);
    $this->postJson("/api/listings/{$place->id}/reports", ['reason' => 'claim'])->assertCreated();

    Sanctum::actingAs(User::factory()->create(['role' => 'admin']));
    $this->postJson('/api/admin/reports/' . Report::first()->id . '/approve-claim')->assertOk();

    expect($place->fresh()->verified_at)->not->toBeNull();
});

it('pulls a place back to review after scam flags from three different people', function () {
    $place = Listing::factory()->create(['status' => 'approved', 'verified_at' => now()]);

    foreach (range(1, 3) as $i) {
        Sanctum::actingAs(User::factory()->create(['role' => 'student']));
        // The same person flagging twice must not count twice.
        $this->postJson("/api/listings/{$place->id}/reports", ['reason' => 'scam'])->assertCreated();
        if ($i === 1) {
            $this->postJson("/api/listings/{$place->id}/reports", ['reason' => 'scam'])->assertCreated();
        }
        expect($place->fresh()->status)->toBe($i < 3 ? 'approved' : 'pending');
    }
    expect($place->fresh()->verified_at)->toBeNull();
});

// ---- accounts ----

it('sends a verification email on signup and blocks unverified owners from posting', function () {
    Notification::fake();

    $token = $this->postJson('/api/register', ['name' => 'Olga', 'email' => 'olga@x.test', 'password' => 'password1', 'role' => 'owner'])
        ->assertCreated()->json('token');
    $user = User::firstWhere('email', 'olga@x.test');
    Notification::assertSentTo($user, VerifyEmail::class);

    $post = fn () => $this->withToken($token)->postJson('/api/listings', [
        'name' => 'X Dorm', 'type' => 'dorm', 'gender_policy' => 'any', 'address' => 'a', 'lat' => 7.07, 'lng' => 125.61,
        'price_min' => 2000, 'rooms_available' => 1, 'contact_phone' => '09171234567',
    ]);
    $post()->assertForbidden();

    $url = URL::temporarySignedRoute('verification.verify', now()->addHour(), ['id' => $user->id, 'hash' => sha1($user->email)]);
    $this->get($url)->assertRedirect('/owner?verified=1');

    $this->app['auth']->forgetGuards(); // the test client caches the user it saw earlier
    $post()->assertCreated();
});

it('rejects a forged verification link', function () {
    $user = User::factory()->unverified()->create();

    $this->get("/verify-email/{$user->id}/" . sha1($user->email))->assertForbidden(); // not signed
    expect($user->fresh()->hasVerifiedEmail())->toBeFalse();
});

it('resets a forgotten password and signs out other sessions', function () {
    Notification::fake();
    $user = User::factory()->unverified()->create(['email' => 'zed@x.test']);
    $user->createToken('old');

    $this->postJson('/api/forgot-password', ['email' => 'nobody@x.test'])->assertOk(); // same answer, no leak
    $this->postJson('/api/forgot-password', ['email' => 'zed@x.test'])->assertOk();

    $token = null;
    Notification::assertSentTo($user, ResetPassword::class, function ($n) use (&$token) { $token = $n->token; return true; });

    $this->postJson('/api/reset-password', ['email' => 'zed@x.test', 'token' => 'wrong', 'password' => 'newpassword1'])->assertStatus(422);
    $this->postJson('/api/reset-password', ['email' => 'zed@x.test', 'token' => $token, 'password' => 'newpassword1'])->assertOk();

    expect($user->fresh()->tokens()->count())->toBe(0)->and($user->fresh()->hasVerifiedEmail())->toBeTrue();
    $this->postJson('/api/login', ['email' => 'zed@x.test', 'password' => 'newpassword1'])->assertOk();
});

it('changes a password only with the current one', function () {
    $user = User::factory()->create(['password' => 'oldpassword1']);
    Sanctum::actingAs($user);

    $this->patchJson('/api/me/password', ['current_password' => 'nope', 'password' => 'newpassword1'])->assertStatus(422);
    $this->patchJson('/api/me/password', ['current_password' => 'oldpassword1', 'password' => 'oldpassword1'])->assertStatus(422);
    $this->patchJson('/api/me/password', ['current_password' => 'oldpassword1', 'password' => 'newpassword1'])->assertOk();

    $this->postJson('/api/login', ['email' => $user->email, 'password' => 'newpassword1'])->assertOk();
});
