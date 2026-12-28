<?php

namespace Database\Seeders;

use App\Services\OsmDormImporter;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $importer = app(OsmDormImporter::class);
        // Apply reviewed closures without reimporting the whole directory on each Render restart.
        if (app()->environment('production') && \App\Models\Listing::exists()) {
            $importer->archiveClosures();
            return;
        }

        $this->call(AmenitySeeder::class);

        $importer->import($importer->snapshot());

        if (app()->environment('local')) {
            $this->call(DemoSeeder::class);
        }
    }
}
