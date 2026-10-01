<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class Listing extends Model
{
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
        'rooms_available', 'contact_name', 'contact_phone', 'facebook_url',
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
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Listing $listing): void {
            $listing->slug = Str::slug($listing->name).'-'.Str::lower(Str::random(6));
        });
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

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    public function favoritedBy()
    {
        return $this->belongsToMany(User::class, 'favorites')->withTimestamps();
    }

    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', 'approved');
    }

    public function scopeNear(Builder $query, float $lat, float $lng, float $radius): Builder
    {
        $distance = '(6371 * acos(cos(radians(?)) * cos(radians(lat)) * cos(radians(lng) - radians(?)) + sin(radians(?)) * sin(radians(lat))))';

        return $query->select('listings.*')
            ->selectRaw("$distance as distance_km", [$lat, $lng, $lat])
            ->having('distance_km', '<=', $radius);
    }

    public function scopeFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['q'] ?? null, fn (Builder $q, string $value) => $q->where(function (Builder $q) use ($value) {
                $q->where('name', 'like', "%{$value}%")
                    ->orWhere('address', 'like', "%{$value}%")
                    ->orWhere('barangay', 'like', "%{$value}%");
            }))
            ->when($filters['type'] ?? null, fn (Builder $q, string $value) => $q->where('type', $value))
            ->when($filters['gender'] ?? null, fn (Builder $q, string $value) => $q->whereIn('gender_policy', [$value, 'any']))
            ->when(isset($filters['min_price']), fn (Builder $q) => $q->where(function (Builder $q) use ($filters) {
                $q->whereNull('price_max')->where('price_min', '<=', $filters['min_price'])
                    ->orWhere('price_max', '>=', $filters['min_price']);
            }))
            ->when(isset($filters['max_price']), fn (Builder $q) => $q->where('price_min', '<=', $filters['max_price']))
            ->when($filters['available'] ?? false, fn (Builder $q) => $q->where('rooms_available', '>', 0))
            ->when($filters['amenities'] ?? [], fn (Builder $q, array $values) => $q->whereHas('amenities', fn (Builder $q) => $q->whereIn('slug', $values)))
            ->when(isset($filters['south'], $filters['north'], $filters['west'], $filters['east']), fn (Builder $q) => $q
                ->whereBetween('lat', [$filters['south'], $filters['north']])
                ->whereBetween('lng', [$filters['west'], $filters['east']]));
    }
}
