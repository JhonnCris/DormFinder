<?php

namespace App\Console\Commands;

use App\Models\Listing;
use Illuminate\Console\Command;

class AddListingPhoto extends Command
{
    protected $signature = 'listings:add-photo {listing : Listing id} {url : Direct https link to an image} {--credit= : Who the photo belongs to, shown under it}';

    protected $description = 'Attach a photo (by link) to a listing. Only use photos you have permission to show.';

    public function handle(): int
    {
        $listing = Listing::findOrFail($this->argument('listing'));
        $url = $this->argument('url');

        if (! preg_match('#^https://#i', $url)) {
            $this->error('The link must start with https://');

            return self::FAILURE;
        }

        $listing->photos()->create([
            'url' => $url,
            'credit' => $this->option('credit'),
            'sort' => (int) $listing->photos()->max('sort') + 1,
        ]);
        $this->info("Added photo to {$listing->name}.");

        return self::SUCCESS;
    }
}
