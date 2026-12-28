<?php

namespace App\Http\Resources;

use App\Models\Listing;
use Illuminate\Http\Resources\Json\JsonResource;

class ListingResource extends JsonResource
{
    public function toArray($request): array
    {
        $age = $this->price_confirmed_at ? (int) abs($this->price_confirmed_at->diffInDays(now())) : null;
        $claimed = $this->isClaimed();
        $facebook = $this->facebook_url;
        // The imported Duhaylungsod URL leads to a café in the same neighborhood.
        if (! $claimed && $this->osm_id === 'way/542683848' && str_contains((string) $facebook, '61575035001523')) {
            $facebook = null;
        }

        return [
            'id'              => $this->id,
            'slug'            => $this->slug,
            'name'            => $this->name,
            'type'            => $this->type,
            'type_label'      => Listing::TYPES[$this->type] ?? $this->type,
            'gender_policy'   => $this->gender_policy,
            'gender_label'    => Listing::GENDERS[$this->gender_policy] ?? $this->gender_policy,
            'description'     => $this->description,
            'house_rules'     => $this->house_rules,
            'address'         => $this->address,
            'barangay'        => $this->barangay,
            'lat'             => $this->lat,
            'lng'             => $this->lng,
            'google_place_id' => $this->google_place_id,
            'price_min'       => $this->price_min,
            'price_max'       => $this->price_max,
            'rooms_available' => $this->rooms_available,
            'contact_name'    => $this->contact_name,
            'contact_phone'   => $this->contact_phone,
            'facebook_url'    => $facebook,
            'price_confirmed_at' => $this->price_confirmed_at?->toIso8601String(),
            'price_age_days'  => $age,
            'price_stale'     => $this->price_min !== null && ($age === null || $age > config('davao.price_stale_days', 60)),
            'claimed'         => $claimed,
            'verified'        => $this->verified_at !== null,
            'price_source'    => $this->price_source,
            'open_reports'    => $this->when(isset($this->open_reports_count), fn () => (int) $this->open_reports_count),
            'source'          => $this->source,
            'osm_url'         => $this->osm_id ? 'https://www.openstreetmap.org/'.$this->osm_id : null,
            'website_url'     => $this->website_url,
            'status'          => $this->status,
            'rating'          => isset($this->reviews_avg_rating) ? round((float) $this->reviews_avg_rating, 1) : null,
            'reviews_count'   => (int) ($this->reviews_count ?? 0),
            'distance_km'     => isset($this->distance_km) ? round((float) $this->distance_km, 2) : null,
            'photo_previews'  => $claimed ? [] : (config('place_previews')[$this->osm_id] ?? []),
            'photo_gallery'   => $claimed ? null : (config('place_galleries')[$this->osm_id] ?? null),
            'nearby_street'   => $claimed ? null : (config('nearby_streets')[$this->osm_id] ?? null),
            'photos'          => $this->whenLoaded('photos', fn () => $this->photos->map(fn ($p) => [
                'id'  => $p->id,
                'url' => $p->publicUrl(),
                'credit' => $p->credit,
            ])),
            'amenities'       => $this->whenLoaded('amenities', fn () => $this->amenities->map(fn ($a) => [
                'id' => $a->id, 'name' => $a->name, 'slug' => $a->slug,
            ])),
            'reviews'         => $this->whenLoaded('reviews', fn () => $this->reviews->map(fn ($r) => [
                'id'         => $r->id,
                'rating'     => $r->rating,
                'comment'    => $r->comment,
                'verified'   => (bool) $r->verified,
                'user'       => $r->user?->name,
                'created_at' => $r->created_at->diffForHumans(),
            ])),
            'owner'           => $this->whenLoaded('owner', fn () => [
                'id' => $this->owner->id, 'name' => $this->owner->name, 'email' => $this->owner->email,
            ]),
            'created_at'      => $this->created_at?->toIso8601String(),
        ];
    }
}
