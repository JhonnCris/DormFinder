<?php

namespace App\Console\Commands;

use App\Models\Listing;
use Illuminate\Console\Command;

class ImportListingDetailsCsv extends Command
{
    protected $signature = 'listings:import-csv {file : CSV with a header row} {--dry-run : Show what would change without saving}';

    protected $description = 'Bulk-add prices, rooms, phones and photos to unclaimed places from a survey CSV';

    public function handle(): int
    {
        $path = $this->argument('file');
        if (! is_readable($path) || ! ($fh = fopen($path, 'r'))) {
            $this->error("Cannot read $path");

            return self::FAILURE;
        }

        $header = array_map(fn ($h) => strtolower(trim($h)), fgetcsv($fh) ?: []);
        if (! array_intersect($header, ['id', 'osm_id', 'name'])) {
            $this->error('The CSV needs an id, osm_id or name column to match places.');

            return self::FAILURE;
        }

        $updated = $skipped = 0;
        $line = 1;
        while (($cells = fgetcsv($fh)) !== false) {
            $line++;
            if (count($cells) !== count($header)) { $this->warn("Line $line: wrong number of columns, skipped."); $skipped++; continue; }
            $row = array_combine($header, array_map('trim', $cells));

            $listing = match (true) {
                ! empty($row['id'] ?? null) => Listing::find($row['id']),
                ! empty($row['osm_id'] ?? null) => Listing::where('osm_id', $row['osm_id'])->first(),
                default => Listing::where('name', $row['name'] ?? '')->get()->whenNotEmpty(fn ($c) => $c->count() === 1 ? $c : collect())->first(),
            };

            if (! $listing) { $this->warn("Line $line: no single matching place, skipped."); $skipped++; continue; }
            if ($listing->isClaimed()) { $this->warn("Line $line: {$listing->name} has an owner, skipped."); $skipped++; continue; }

            $price = $this->int($row['price_min'] ?? null);
            if ($price !== null) {
                $listing->forceFill([
                    'price_min' => $price,
                    'price_max' => $this->int($row['price_max'] ?? null),
                    'price_confirmed_at' => now(),
                    'price_source' => 'community',
                ]);
            }
            if (($rooms = $this->int($row['rooms'] ?? null)) !== null) $listing->rooms_available = $rooms;
            if (! empty($row['phone'] ?? null) && ! $listing->contact_phone) $listing->contact_phone = substr($row['phone'], 0, 30);

            $photo = $row['photo_url'] ?? '';
            $addPhoto = str_starts_with($photo, 'https://') && $listing->photos()->count() < 6;

            $this->line(($this->option('dry-run') ? '[dry] ' : '')."Line $line: {$listing->name}".($price !== null ? " price $price" : '').($addPhoto ? ' +photo' : ''));

            if (! $this->option('dry-run')) {
                $listing->save();
                if ($addPhoto) {
                    $listing->photos()->create(['url' => $photo, 'credit' => $row['credit'] ?? null, 'sort' => (int) $listing->photos()->max('sort') + 1]);
                }
            }
            $updated++;
        }
        fclose($fh);

        $this->info("Updated $updated, skipped $skipped.");

        return self::SUCCESS;
    }

    private function int(?string $v): ?int
    {
        $v = preg_replace('/[^\d]/', '', (string) $v);

        return $v === '' ? null : (int) $v;
    }
}
