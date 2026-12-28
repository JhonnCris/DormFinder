<?php

use App\Models\Listing;
use App\Services\OsmDormImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->importer = app(OsmDormImporter::class);
});

it('finds a nearby dorm by lowercase name and paginates the radius search', function () {
    // Some SQLite builds omit the math functions provided by MySQL and Postgres.
    if (DB::getDriverName() === 'sqlite') {
        foreach (['radians' => 'deg2rad', 'cos' => 'cos', 'sin' => 'sin', 'acos' => 'acos'] as $sql => $php) {
            DB::connection()->getPdo()->sqliteCreateFunction($sql, $php, 1);
        }
    }
    $this->importer->import($this->importer->snapshot());
    $place = Listing::where('osm_id', 'node/1256993845')->firstOrFail();
    $this->getJson("/api/listings?q=chejenlou&lat={$place->lat}&lng={$place->lng}&radius=1&sort=nearest")
        ->assertOk()->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.id', $place->id);
    $this->getJson('/api/listings?q=chejenlou&lat=7.1&lng=125.6&radius=1&sort=nearest')
        ->assertOk()->assertJsonPath('meta.total', 0);
});

it('withdraws closed locations from cached results and direct links without changing owner listings', function () {
    $closed = config('davao.closed_osm_ids');
    config(['davao.closed_osm_ids' => []]);
    $this->importer->import($this->importer->snapshot());
    $places = Listing::whereIn('osm_id', $closed)->get();
    expect($places)->toHaveCount(4);
    $owner = $places->pop();
    $owner->forceFill(['source' => 'owner'])->save();
    $total = Listing::approved()->count();
    $this->getJson('/api/listings')->assertJsonPath('meta.total', $total);

    config(['davao.closed_osm_ids' => $closed]);
    $this->importer->archiveClosures();
    $this->getJson('/api/listings')->assertJsonPath('meta.total', $total - $places->count());
    $this->importer->import($this->importer->snapshot());
    foreach ($places as $place) {
        expect($place->fresh()->status)->toBe('closed');
        $this->getJson("/api/listings/{$place->id}")->assertNotFound();
    }
    $this->getJson("/api/listings/{$owner->id}")->assertOk()->assertJsonPath('data.claimed', true);
});

it('imports real places without inventing prices or contacts', function () {
    $stats = $this->importer->import($this->importer->snapshot());

    expect($stats['created'])->toBeGreaterThan(50);
    expect(Listing::whereIn('osm_id', config('davao.closed_osm_ids'))->exists())->toBeFalse();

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
        if (str_contains($gallery['url'], 'facebook.com')) {
            $posts = array_values($gallery['facebook_rooms'] ?? []);
            if (isset($gallery['facebook_photo'])) {
                $posts[] = $gallery['facebook_photo'];
            }
            expect($posts)->not->toBeEmpty()
                ->and(array_unique($posts))->toHaveCount(count($posts))
                ->and($gallery['height'])->toBeInt()->toBeGreaterThan(0);
            foreach ($posts as $post) {
                expect($post)->toMatch('/^\d+$/');
            }
        }
        if (isset($gallery['street_view'])) {
            expect($gallery['street_view'])->toStartWith('https://www.google.com/maps/embed?pb=')
                ->toMatch('/!6m8!1m7!1s[\w-]+!2m2!1d[\d.]+!2d[\d.]+!3f[\d.]+!4f/')
                ->not->toContain('!4f-90!');
            if (str_contains($gallery['url'], 'map_action=pano')) {
                parse_str(parse_url($gallery['url'], PHP_URL_QUERY), $params);
                expect($gallery['street_view'])->toContain('!1s'.$params['pano'].'!');
            }
        }
        if (isset($gallery['thumbnail'])) {
            $thumb = $gallery['thumbnail'];
            expect($thumb['credit'])->toContain('Google Maps')
                ->and($thumb['alt'])->not->toBeEmpty()
                ->and($thumb['url'])->toMatch('~^https://lh\d+\.googleusercontent\.com/~')
                ->and(rawurldecode($gallery['url']))->toContain(substr($thumb['url'], strlen('https:')).'!7i');
        }
        if (isset($gallery['place_id'])) {
            expect($gallery['url'])->toStartWith('https://www.google.com/maps/')
                ->and($gallery['place_id'])->toMatch('/^ChIJ[\w-]+$/');
        }
    }
});

it('keeps nearby streets separate from property images and removes them on claim', function () {
    $this->importer->import($this->importer->snapshot());
    $streets = config('nearby_streets');
    $streetOnly = array_diff_key($streets, config('place_galleries'), config('place_previews'));
    expect(Listing::whereIn('osm_id', array_keys($streets))->count())->toBe(count($streets));
    foreach ($streets as $street) {
        expect($street['embed'])->toMatch('~^https://www\.google\.com/maps/embed\?pb=.*!6m8!1m7!1s[\w-]+!2m2!1d~');
    }

    $place = Listing::where('osm_id', array_key_first($streetOnly))->firstOrFail();
    $uri = '/api/listings/'.$place->id;
    $this->getJson($uri)->assertOk()->assertJsonPath('data.nearby_street.embed', $streets[$place->osm_id]['embed'])
        ->assertJsonPath('data.photo_gallery', null)->assertJsonPath('data.photo_previews', []);
    $this->getJson('/api/listings?with_photos=1&ids[]='.$place->id)->assertOk()->assertJsonPath('meta.total', 0);
    $place->forceFill(['source' => 'owner'])->save();
    $this->getJson($uri)->assertJsonPath('data.nearby_street', null);
});

it('keeps the Facebook gallery and street panorama independent on a shared pin', function () {
    $this->importer->import($this->importer->snapshot());
    $place = Listing::where('osm_id', 'node/1256993845')->firstOrFail();
    $uri = '/api/listings/'.$place->id;
    $this->getJson($uri)->assertOk()
        ->assertJsonPath('data.photo_gallery.facebook_photo', '509072731219135')
        ->assertJsonPath('data.photo_gallery.facebook_rooms.Bunk beds · archived post', '3495932937106105')
        ->assertJsonPath('data.nearby_street.embed', config('nearby_streets')[$place->osm_id]['embed']);
    $this->getJson('/api/listings?with_photos=1&ids[]='.$place->id)->assertOk()->assertJsonPath('meta.total', 1);
    $place->forceFill(['source' => 'owner'])->save();
    $this->getJson($uri)->assertJsonPath('data.nearby_street', null)->assertJsonPath('data.photo_gallery', null);
});

it('only enables Google media on the finder when a browser key is configured', function () {
    config(['services.google_maps.browser_key' => null]);
    $page = $this->get('/')->assertOk()->assertDontSee('data-google-maps-key');
    expect($page->headers->get('Content-Security-Policy'))
        ->toContain('https://routing.openstreetmap.de')
        ->toContain('https://www.facebook.com')->not->toContain('maps.googleapis.com');

    config(['services.google_maps.browser_key' => 'test-browser-key']);
    $page = $this->get('/')->assertOk()->assertSee('data-google-maps-key="test-browser-key"', false);
    expect($page->headers->get('Content-Security-Policy'))
        ->toContain('https://maps.googleapis.com')->toContain('https://places.googleapis.com');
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
