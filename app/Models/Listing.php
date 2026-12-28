<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class Listing extends Model
{
    use \Illuminate\Database\Eloquent\Factories\HasFactory;

    public const TYPES = [
        'dorm' => 'Dormitory',
        'boarding_house' => 'Boarding house',
        'bedspace' => 'Bedspace',
        'apartment' => 'Apartment',
    ];

    public const GENDERS = [
        'any' => 'Any gender',
        'male' => 'Men only',
        'female' => 'Women only',
    ];

    protected $fillable = [
        'name', 'type', 'gender_policy', 'description', 'house_rules', 'address',
        'barangay', 'lat', 'lng', 'google_place_id', 'price_min', 'price_max',
        'rooms_available', 'contact_name', 'contact_phone', 'facebook_url', 'website_url',
    ];

    protected function casts(): array
    {
        return [
            'lat' => 'float',
            'lng' => 'float',
            'price_min' => 'integer',
            'price_max' => 'integer',
            'rooms_available' => 'integer',
            'price_confirmed_at' => 'datetime',
            'verified_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Listing $listing): void {
            $listing->slug = Str::slug($listing->name).'-'.Str::lower(Str::random(6));
        });
    }

    /** True once a real owner has posted or claimed the place (vs. an unclaimed OpenStreetMap import). */
    public function isClaimed(): bool
    {
        return $this->source !== 'osm';
    }

    public function owner()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function photos()
    {
        return $this->hasMany(ListingPhoto::class)->orderBy('sort');
    }

    public function amenities()
    {
        return $this->belongsToMany(Amenity::class, 'amenity_listing');
    }

    public function reports()
    {
        return $this->hasMany(Report::class);
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    public function favoritedBy()
    {
        return $this->belongsToMany(User::class, 'favorites')->withTimestamps();
    }

    /** Bumping this version makes every cached public search stale at once. */
    public static function flushCache(): void
    {
        Cache::add('listings:version', 1);
        Cache::increment('listings:version');
    }

    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', 'approved');
    }

    public function scopeNear(Builder $query, float $lat, float $lng, float $radius): Builder
    {
        $cosine = 'cos(radians(?)) * cos(radians(lat)) * cos(radians(lng) - radians(?)) + sin(radians(?)) * sin(radians(lat))';
        // Roundoff at the exact pin can put acos outside its domain.
        $clamped = $query->getConnection()->getDriverName() === 'sqlite'
            ? "min(1, max(-1, $cosine))" : "least(1, greatest(-1, $cosine))";
        $distance = "(6371 * acos($clamped))";

        // Cheap box test first so the database can use the lat/lng index before doing trigonometry.
        $dLat = $radius / 111.0;
        $dLng = $radius / (111.0 * max(0.01, cos(deg2rad($lat))));

        return $query->select('listings.*')
            ->whereBetween('lat', [$lat - $dLat, $lat + $dLat])
            ->whereBetween('lng', [$lng - $dLng, $lng + $dLng])
            ->selectRaw("$distance as distance_km", [$lat, $lng, $lat])
            ->whereRaw("$distance <= ?", [$lat, $lng, $lat, $radius]);
    }

    public function scopeFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['q'] ?? null, fn (Builder $q, string $value) => $q->where(function (Builder $q) use ($value) {
                $q->whereLike('name', "%{$value}%")
                    ->orWhereLike('address', "%{$value}%")
                    ->orWhereLike('barangay', "%{$value}%");
            }))
            ->when($filters['type'] ?? null, fn (Builder $q, string $value) => $q->where('type', $value))
            ->when($filters['gender'] ?? null, fn (Builder $q, string $value) => $q->whereIn('gender_policy', [$value, 'any']))
            // Places with no listed price stay visible unless the student asks for priced places only.
            ->when(isset($filters['min_price']), fn (Builder $q) => $q->where(fn (Builder $q) => $q
                ->whereNull('price_min')->orWhereRaw('coalesce(price_max, price_min) >= ?', [$filters['min_price']])))
            ->when(isset($filters['max_price']), fn (Builder $q) => $q->where(fn (Builder $q) => $q
                ->whereNull('price_min')->orWhere('price_min', '<=', $filters['max_price'])))
            ->when($filters['ids'] ?? [], fn (Builder $q, array $ids) => $q->whereIn('listings.id', $ids))
            ->when($filters['priced'] ?? false, fn (Builder $q) => $q->whereNotNull('price_min'))
            ->when($filters['with_photos'] ?? false, fn (Builder $q) => $q->where(fn (Builder $q) => $q
                ->whereHas('photos')
                ->orWhere(fn (Builder $q) => $q->where('source', 'osm')
                    ->whereIn('osm_id', array_keys(config('place_previews') + config('place_galleries'))))))
            ->when($filters['available'] ?? false, fn (Builder $q) => $q->where('rooms_available', '>', 0))
            ->when($filters['amenities'] ?? [], fn (Builder $q, array $values) => $q->whereHas('amenities', fn (Builder $q) => $q->whereIn('slug', $values)))
            ->when(isset($filters['south'], $filters['north'], $filters['west'], $filters['east']), fn (Builder $q) => $q
                ->whereBetween('lat', [$filters['south'], $filters['north']])
                ->whereBetween('lng', [$filters['west'], $filters['east']]));
    }
}
