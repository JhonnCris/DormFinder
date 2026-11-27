<?php

namespace Database\Seeders;

use App\Services\OsmDormImporter;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(AmenitySeeder::class);

        $importer = app(OsmDormImporter::class);
        $importer->import($importer->snapshot());

        if (app()->environment('local')) {
            $this->call(DemoSeeder::class);
        }
    }
}
