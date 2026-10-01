<?php

namespace Database\Seeders;

use App\Models\Amenity;
use App\Models\Listing;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Fictional demo data so the map has something to show.
 * Names are made up and coordinates are only roughly near the campuses. Delete before going live.
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(['email' => 'admin@dormfinder.test'], [
            'name' => 'Site Admin', 'password' => 'password', 'role' => 'admin',
        ]);
        $owner = User::firstOrCreate(['email' => 'owner@dormfinder.test'], [
            'name' => 'Demo Owner', 'password' => 'password', 'role' => 'owner', 'phone' => '09171234567',
        ]);
        $student = User::firstOrCreate(['email' => 'student@dormfinder.test'], [
            'name' => 'Demo Student', 'password' => 'password', 'role' => 'student',
        ]);

        $amenity = fn (array $slugs) => Amenity::whereIn('slug', $slugs)->pluck('id')->all();

        $rows = [
            ['Demo Roxas Female Dorm', 'dorm', 'female', 'Roxas Avenue', 'Poblacion', 7.0735, 125.6105, 4500, 6500, 5, ['wifi', 'air-conditioned', 'cctv', 'study-area', 'laundry-area']],
            ['Demo Matina Student Haus', 'boarding_house', 'any', 'Matina Crossing', 'Matina', 7.0605, 125.5975, 2800, 3800, 3, ['wifi', 'electric-fan', 'shared-cr', 'kitchen-access']],
            ['Demo Obrero Bedspace', 'bedspace', 'male', 'Obrero', 'Obrero', 7.0880, 125.6150, 1500, 1800, 8, ['electric-fan', 'shared-cr', 'water-included']],
            ['Demo Mintal Nook', 'boarding_house', 'any', 'Mintal Road', 'Mintal', 7.0850, 125.4970, 2000, 2800, 6, ['wifi', 'electric-fan', 'kitchen-access', 'parking']],
            ['Demo Sta. Ana Rooms', 'apartment', 'any', 'Sta. Ana Avenue', 'Sta. Ana', 7.0760, 125.6270, 6500, 9000, 2, ['wifi', 'air-conditioned', 'own-cr', 'parking', 'cctv']],
            ['Demo Recto Ladies Dorm', 'dorm', 'female', 'C.M. Recto Street', 'Poblacion', 7.0668, 125.6090, 3500, 5200, 0, ['wifi', 'air-conditioned', 'cctv', 'shared-cr']],
            ['Demo Bajada Boarders', 'boarding_house', 'male', 'J.P. Laurel Avenue', 'Bajada', 7.0930, 125.6140, 2200, 3000, 4, ['wifi', 'electric-fan', 'laundry-area', 'free-curfew']],
            ['Demo Ecoland Studio', 'apartment', 'any', 'Ecoland Drive', 'Ecoland', 7.0480, 125.5960, 7500, 11000, 1, ['wifi', 'air-conditioned', 'own-cr', 'kitchen-access', 'parking']],
        ];

        foreach ($rows as [$name, $type, $gender, $address, $brgy, $lat, $lng, $min, $max, $rooms, $amen]) {
            $listing = Listing::firstOrCreate(['name' => $name], [
                'user_id' => $owner->id, 'type' => $type, 'gender_policy' => $gender,
                'description' => 'Demo listing. Clean, quiet, and a short walk from jeepney routes.',
                'address' => "$address, Davao City", 'barangay' => $brgy, 'lat' => $lat, 'lng' => $lng,
                'price_min' => $min, 'price_max' => $max, 'rooms_available' => $rooms,
                'contact_name' => 'Demo Owner', 'contact_phone' => '09171234567',
                'house_rules' => "Quiet hours after 10 PM.\nNo smoking indoors.",
                'status' => 'approved',
            ]);
            $listing->amenities()->syncWithoutDetaching($amenity($amen));
        }

        // Price freshness demo: most prices are recent, one is stale so the warning is visible.
        Listing::query()->update(['price_confirmed_at' => now()->subDays(rand(2, 30))]);
        Listing::where('name', 'Demo Recto Ladies Dorm')->update(['price_confirmed_at' => now()->subDays(95)]);

        Review::updateOrCreate(
            ['listing_id' => Listing::where('name', 'Demo Matina Student Haus')->value('id'), 'user_id' => $student->id],
            ['rating' => 4, 'comment' => 'Quiet and the owner is responsive.']
        );
    }
}
