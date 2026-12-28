<?php

namespace App\Services;

use App\Models\Listing;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Imports real dorms / boarding houses mapped on OpenStreetMap (ODbL) as unclaimed directory listings.
 * Prices, room counts and phone numbers are NOT invented: they stay empty until an owner claims the place.
 */
class OsmDormImporter
{
    public const SNAPSHOT = 'database/data/osm-davao-raw.json';

    private const OVERPASS = 'https://overpass-api.de/api/interpreter';

    private const QUERY = '[out:json][timeout:60];(
        nwr["name"~"dorm|boarding|bedspace|bed space|ladies|lodging",i](6.85,125.3,7.25,125.75);
        nwr["amenity"~"dormitory|student_accommodation"](6.85,125.3,7.25,125.75);
        nwr["building"="dormitory"](6.85,125.3,7.25,125.75);
    );out center tags;';

    private const NAME_PATTERN = '/dorm|boarding|bed ?space|ladies|student/i';

    /** @return array<int, array> raw Overpass elements */
    public function fetch(): array
    {
        $res = Http::withUserAgent('DormFinderDavao/1.0')->timeout(120)->get(self::OVERPASS, ['data' => self::QUERY]);

        return $res->throw()->json('elements', []);
    }

    public function snapshot(): array
    {
        return json_decode(file_get_contents(base_path(self::SNAPSHOT)), true)['elements'] ?? [];
    }

    /** Keep reviews and history while withdrawing closed imports from public access. */
    public function archiveClosures(): void
    {
        $changed = Listing::where('source', 'osm')->where('status', 'approved')
            ->whereIn('osm_id', config('davao.closed_osm_ids'))
            ->update(['status' => 'closed']);

        if ($changed) Listing::flushCache();
    }

    /** @return array{created:int, updated:int, skipped:int, removed:int} */
    public function import(array $elements): array
    {
        $this->archiveClosures();
        $owner = User::firstOrCreate(
            ['email' => 'directory@dormfinder.local'],
            ['name' => 'Dorm Finder Directory', 'password' => Str::random(40), 'role' => 'admin']
        );

        $stats = ['created' => 0, 'updated' => 0, 'skipped' => 0, 'removed' => 0];
        $seen = [];

        foreach ($this->dedupe(array_filter(array_map(fn ($el) => $this->transform($el), $elements))) as $row) {
            $seen[] = $row['osm_id'];
            if (in_array($row['osm_id'], config('davao.closed_osm_ids'), true)) {
                $stats['skipped']++;
                continue;
            }

            $listing = Listing::firstOrNew(['osm_id' => $row['osm_id']]);
            $isNew = ! $listing->exists;

            // Never overwrite a place an owner has since claimed and edited.
            if (! $isNew && $listing->source !== 'osm') { $stats['skipped']++; continue; }

            $extra = $isNew ? ['user_id' => $owner->id, 'status' => 'approved', 'source' => 'osm'] : [];
            $listing->forceFill($row + $extra)->save();
            $stats[$isNew ? 'created' : 'updated']++;
        }

        // Drop unclaimed entries that vanished from OpenStreetMap or were merged as duplicates.
        if ($seen) {
            $stale = Listing::where('source', 'osm')->where('status', '!=', 'closed')->whereNotIn('osm_id', $seen)->get();
            $stats['removed'] = $stale->count();
            $stale->each->delete();
        }

        return $stats;
    }

    /**
     * OpenStreetMap often maps one building twice (a node and a way, or two spellings).
     * Keep the first of any pair with the same simplified name within 150 m.
     *
     * @param  array<int, array>  $rows
     * @return array<int, array>
     */
    public function dedupe(array $rows): array
    {
        $kept = [];
        foreach ($rows as $row) {
            $key = Str::of($row['name'])->lower()->replaceMatches("/['\u{2019}]s\\b/u", '')->replaceMatches('/dormitory|dormitel|dorm|ladies|the|[^a-z0-9]/', '')->toString();
            foreach ($kept as $other) {
                if ($other['_key'] === $key && $this->meters($row, $other) < 150) continue 2;
            }
            $kept[] = $row + ['_key' => $key];
        }

        return array_map(function ($r) { unset($r['_key']); return $r; }, $kept);
    }

    private function meters(array $a, array $b): float
    {
        $dLat = ($a['lat'] - $b['lat']) * 111_000;
        $dLng = ($a['lng'] - $b['lng']) * 111_000 * cos(deg2rad($a['lat']));

        return sqrt($dLat ** 2 + $dLng ** 2);
    }

    public function transform(array $el): ?array
    {
        $t = $el['tags'] ?? [];
        $lat = $el['lat'] ?? $el['center']['lat'] ?? null;
        $lng = $el['lon'] ?? $el['center']['lon'] ?? null;
        $name = trim($t['name'] ?? '');
        $amenity = $t['amenity'] ?? '';

        if (! $name || $lat === null || isset($t['disused:amenity']) || isset($t['disused:tourism'])) return null;

        $isDorm = preg_match(self::NAME_PATTERN, $name)
            || in_array($amenity, ['dormitory', 'student_accommodation', 'student_accomodation'], true)
            || ($t['building'] ?? '') === 'dormitory';
        if (! $isDorm) return null;

        $b = config('davao.bounds');
        if ($lat < $b['south'] || $lat > $b['north'] || $lng < $b['west'] || $lng > $b['east']) return null;

        $facebook = $website = null;
        foreach ([$t['contact:facebook'] ?? null, $t['facebook'] ?? null, $t['contact:website'] ?? null, $t['website'] ?? null] as $url) {
            if (! $url) continue;
            if (! preg_match('#^https?://#i', $url)) {
                $url = str_contains($url, '.') ? "https://$url" : "https://facebook.com/$url";
            }
            if (str_contains($url, 'facebook.com')) { $facebook ??= $url; } else { $website ??= $url; }
        }

        $school = $this->nearestSchool((float) $lat, (float) $lng);
        $addr = collect([
            $t['addr:housenumber'] ?? null, $t['addr:housename'] ?? null, $t['addr:street'] ?? null,
            $t['addr:place'] ?? null, $t['addr:neighbourhood'] ?? null, $t['addr:barangay'] ?? null,
        ])->filter()->implode(', ');
        $barangay = $t['addr:barangay'] ?? $t['addr:neighbourhood'] ?? $t['addr:suburb'] ?? $t['addr:district'] ?? null;

        $lower = Str::lower($name);
        $type = match (true) {
            str_contains($lower, 'boarding') => 'boarding_house',
            (bool) preg_match('/bed ?space/', $lower) => 'bedspace',
            ! preg_match('/dorm|ladies|student/', $lower) && ($t['tourism'] ?? '') === 'apartment' => 'apartment',
            default => 'dorm',
        };
        $gender = match (true) {
            (bool) preg_match('/ladies|women|girls|female/', $lower) => 'female',
            (bool) preg_match('/\b(men|boys|male|gents)\b/', $lower) => 'male',
            default => 'any',
        };

        $description = 'Listed from OpenStreetMap, so rates and availability have not been confirmed by the owner yet. Call or message to ask.';
        if ($school) {
            $description .= " About {$school['km']} km from {$school['name']}.";
        }
        $description .= "\nOwner of this place? Use \"Claim this listing\" to add your rates, photos and contact details.";

        return [
            'osm_id'        => ($el['type'] ?? 'node').'/'.$el['id'],
            'name'          => Str::limit($name, 120, ''),
            'type'          => $type,
            'gender_policy' => $gender,
            'description'   => $description,
            'address'       => ($addr ? "$addr, " : '').'Davao City',
            'barangay'      => $barangay ? Str::limit($barangay, 120, '') : null,
            'lat'           => round($lat, 7),
            'lng'           => round($lng, 7),
            'contact_phone' => $this->phone($t),
            'facebook_url'  => $facebook,
            'website_url'   => $website,
        ];
    }

    private function phone(array $t): ?string
    {
        $p = $t['contact:phone'] ?? $t['phone'] ?? null;
        $p = $p ? Str::of($p)->before(';')->trim()->toString() : null;

        return $p ? Str::limit($p, 30, '') : null;
    }

    private function nearestSchool(float $lat, float $lng): ?array
    {
        $best = null;
        foreach (config('davao.schools') as $s) {
            $d = 6371 * acos(min(1, cos(deg2rad($lat)) * cos(deg2rad($s['lat'])) * cos(deg2rad($s['lng']) - deg2rad($lng)) + sin(deg2rad($lat)) * sin(deg2rad($s['lat']))));
            if ($best === null || $d < $best['km']) $best = ['name' => $s['name'], 'km' => $d];
        }

        return $best && $best['km'] <= 2.5 ? ['name' => $best['name'], 'km' => round($best['km'], 1)] : null;
    }
}
