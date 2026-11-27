<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<\App\Models\Listing> */
class ListingFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->state(['role' => 'owner']),
            'name' => fake()->unique()->company().' Dorm',
            'type' => 'dorm',
            'gender_policy' => 'any',
            'address' => 'Roxas Avenue, Davao City',
            'lat' => 7.07,
            'lng' => 125.61,
            'price_min' => 3000,
            'rooms_available' => 2,
            'contact_phone' => '09171234567',
            'status' => 'pending',
            'source' => 'owner',
            'price_confirmed_at' => now(),
        ];
    }
}
