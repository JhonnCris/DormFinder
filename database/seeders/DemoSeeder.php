<?php

namespace Database\Seeders;

use App\Models\Listing;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Local-only test accounts (admin / owner / student). Listings come from the real OpenStreetMap import.
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(['email' => 'admin@dormfinder.test'], [
            'name' => 'Site Admin', 'password' => 'password', 'role' => 'admin',
        ]);
        User::firstOrCreate(['email' => 'owner@dormfinder.test'], [
            'name' => 'Demo Owner', 'password' => 'password', 'role' => 'owner', 'phone' => '09171234567',
        ]);
        User::firstOrCreate(['email' => 'student@dormfinder.test'], [
            'name' => 'Demo Student', 'password' => 'password', 'role' => 'student',
        ]);

        // Test accounts skip the email step.
        User::whereIn('email', ['admin@dormfinder.test', 'owner@dormfinder.test', 'student@dormfinder.test'])
            ->update(['email_verified_at' => now()]);

        // Earlier versions seeded made-up places; remove them now that real ones are imported.
        Listing::where('name', 'like', 'Demo %')->delete();
    }
}
