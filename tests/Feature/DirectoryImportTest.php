<?php

use App\Models\Listing;
use App\Services\OsmDormImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->importer = app(OsmDormImporter::class);
});

it('imports real places without inventing prices or contacts', function () {
    $stats = $this->importer->import($this->importer->snapshot());

    expect($stats['created'])->toBeGreaterThan(50);

    $place = Listing::where('source', 'osm')->first();
    expect($place->price_min)->toBeNull()
        ->and($place->status)->toBe('approved')
        ->and($place->isClaimed())->toBeFalse();
});

it('matches the photo filter to unique imported properties with a preview or a gallery', function () {
    $this->importer->import($this->importer->snapshot());
    $expected = array_keys(config('place_previews') + config('place_galleries'));
    $this->getJson('/api/listings?with_photos=1&per_page=200')->assertOk()
        ->assertJsonPath('meta.total', count($expected));

    foreach (config('place_galleries') as $gallery) {
        expect($gallery['url'])->toMatch('~^https://www\.(google\.com/maps/@|facebook\.com/[\w.]+/photos$)~');
    }
});

it('is idempotent', function () {
    $this->importer->import($this->importer->snapshot());
    $count = Listing::count();

    $stats = $this->importer->import($this->importer->snapshot());

    expect(Listing::count())->toBe($count)->and($stats['created'])->toBe(0);
});

it('does not overwrite a place an owner has claimed', function () {
    $this->importer->import($this->importer->snapshot());
    $listing = Listing::first();
    $listing->forceFill(['source' => 'owner', 'name' => 'Renamed by owner'])->save();

    $this->importer->import($this->importer->snapshot());

    expect($listing->fresh()->name)->toBe('Renamed by owner');
});

it('lists unpriced places publicly and blocks inquiries to unclaimed ones', function () {
    $this->importer->import($this->importer->snapshot());
    $listing = Listing::first();

    $this->getJson('/api/listings?per_page=5')->assertOk()->assertJsonPath('data.0.claimed', false);

    $this->postJson("/api/listings/{$listing->id}/inquiries", [
        'name' => 'Ana', 'phone' => '09171234567', 'message' => 'Is a room open?',
    ])->assertStatus(422);
});

it('classifies women-only dorms from the name', function () {
    $row = $this->importer->transform([
        'type' => 'node', 'id' => 1, 'lat' => 7.07, 'lon' => 125.61,
        'tags' => ['name' => "Carl's Ladies Dormitory"],
    ]);

    expect($row['gender_policy'])->toBe('female')->and($row['type'])->toBe('dorm');
});

it('skips places outside the Davao Region', function () {
    expect($this->importer->transform([
        'type' => 'node', 'id' => 2, 'lat' => 14.6, 'lon' => 121.0, 'tags' => ['name' => 'Manila Dormitory'],
    ]))->toBeNull();
});
