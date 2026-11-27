<?php

namespace App\Console\Commands;

use App\Models\Listing;
use App\Notifications\PriceReminder;
use Illuminate\Console\Command;

class RemindStalePrices extends Command
{
    protected $signature = 'listings:remind-stale';

    protected $description = 'Email owners whose approved listings have not had their price confirmed recently';

    public function handle(): int
    {
        $cutoff = now()->subDays(config('davao.price_stale_days', 60));

        // Only places with a real owner and a price; unclaimed directory entries have nobody to remind.
        $groups = Listing::approved()->where('source', 'owner')->whereNotNull('price_min')
            ->where(fn ($q) => $q->whereNull('price_confirmed_at')->orWhere('price_confirmed_at', '<', $cutoff))
            ->with('owner')->get()->groupBy('user_id');

        foreach ($groups as $listings) {
            $listings->first()->owner?->notify(new PriceReminder($listings));
        }

        $this->info("Reminded {$groups->count()} owner(s).");

        return self::SUCCESS;
    }
}
