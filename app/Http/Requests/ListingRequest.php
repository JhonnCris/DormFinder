<?php

namespace App\Http\Requests;

use App\Models\Listing;
use Illuminate\Foundation\Http\FormRequest;

class ListingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // role + ownership are enforced by middleware / controller
    }

    public function rules(): array
    {
        $b = config('davao.bounds');

        return [
            'name'            => 'required|string|max:120',
            'type'            => 'required|in:' . implode(',', array_keys(Listing::TYPES)),
            'gender_policy'   => 'required|in:' . implode(',', array_keys(Listing::GENDERS)),
            'description'     => 'nullable|string|max:3000',
            'house_rules'     => 'nullable|string|max:2000',
            'address'         => 'required|string|max:255',
            'barangay'        => 'nullable|string|max:120',
            'lat'             => "required|numeric|between:{$b['south']},{$b['north']}",
            'lng'             => "required|numeric|between:{$b['west']},{$b['east']}",
            'google_place_id' => 'nullable|string|max:255',
            'website_url'     => 'nullable|url|max:255',
            'price_min'       => 'required|integer|min:0|max:1000000',
            'price_max'       => 'nullable|integer|gte:price_min|max:1000000',
            'rooms_available' => 'required|integer|min:0|max:500',
            'contact_name'    => 'nullable|string|max:120',
            'contact_phone'   => 'required|string|max:30',
            'facebook_url'    => 'nullable|url|max:255',
            'amenities'       => 'nullable|array',
            'amenities.*'     => 'integer|exists:amenities,id',
            'photos'          => 'nullable|array|max:6',
            'photos.*'        => 'image|mimes:jpg,jpeg,png,webp|max:4096',
            'photo_urls'      => 'nullable|array|max:6',
            'photo_urls.*'    => ['url:https', 'max:500'],
            'remove_photo_ids'   => 'nullable|array',
            'remove_photo_ids.*' => 'integer',
        ];
    }

    public function messages(): array
    {
        return [
            'lat.between'  => 'The pin must be inside the Davao Region.',
            'lng.between'  => 'The pin must be inside the Davao Region.',
            'lat.required' => 'Drop a pin on the map to set the exact location.',
        ];
    }
}
