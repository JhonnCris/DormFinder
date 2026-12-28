<?php

namespace Database\Seeders;

use App\Services\OsmDormImporter;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // A Render cold start must not reimport places over a moderated directory.
        if (app()->environment('production') && \App\Models\Listing::exists()) {
            return;
        }

        $this->call(AmenitySeeder::class);

        $importer = app(OsmDormImporter::class);
        $importer->import($importer->snapshot());

        if (app()->environment('local')) {
            $this->call(DemoSeeder::class);
        }
    }
}
