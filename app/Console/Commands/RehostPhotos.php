<?php

namespace App\Console\Commands;

use App\Models\ListingPhoto;
use App\Services\PhotoRehoster;
use Illuminate\Console\Command;

class RehostPhotos extends Command
{
    protected $signature = 'photos:rehost';

    protected $description = 'Copy photos that were added by link onto our own storage';

    public function handle(PhotoRehoster $rehoster): int
    {
        $ok = $failed = 0;

        ListingPhoto::whereNotNull('url')->whereNull('path')->each(function (ListingPhoto $photo) use ($rehoster, &$ok, &$failed) {
            $rehoster->rehost($photo) ? $ok++ : $failed++;
        });

        $this->info("Re-hosted $ok photo(s); $failed could not be copied and keep their original link.");

        return self::SUCCESS;
    }
}
