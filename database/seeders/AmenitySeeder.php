<?php

namespace Database\Seeders;

use App\Models\Amenity;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class AmenitySeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            'WiFi', 'Air-conditioned', 'Electric fan', 'Own CR', 'Shared CR', 'Kitchen access',
            'Laundry area', 'Parking', 'CCTV', 'Study area', 'Water included',
            'Electricity sub-metered', 'Bed & mattress provided', 'Free curfew', 'Visitors allowed',
        ] as $name) {
            Amenity::firstOrCreate(['slug' => Str::slug($name)], ['name' => $name]);
        }
    }
}
