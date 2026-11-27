<?php

namespace App\Console\Commands;

use App\Services\OsmDormImporter;
use Illuminate\Console\Command;

class ImportOsmDorms extends Command
{
    protected $signature = 'listings:import-osm {--refresh : Download the latest data from OpenStreetMap instead of using the bundled snapshot}';

    protected $description = 'Import real Davao dorms and boarding houses from OpenStreetMap as unclaimed listings';

    public function handle(OsmDormImporter $importer): int
    {
        $elements = $this->option('refresh') ? $importer->fetch() : $importer->snapshot();
        $stats = $importer->import($elements);

        $this->info("Created {$stats['created']}, updated {$stats['updated']}, skipped {$stats['skipped']}, removed duplicates/outdated {$stats['removed']}.");
        $this->line('Data © OpenStreetMap contributors (ODbL).');

        return self::SUCCESS;
    }
}
