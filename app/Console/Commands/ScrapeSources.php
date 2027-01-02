<?php

namespace App\Console\Commands;

use App\Models\Opportunity;
use App\Models\Source;
use App\Services\Scrapers\FreeTreeScraper;
use App\Services\Scrapers\KecharaScraper;
use App\Services\Scrapers\Scraper;
use App\Services\Scrapers\SpcaPenangScraper;
use Illuminate\Console\Command;
use Throwable;

// php artisan scrape:run            all sources that are On
// php artisan scrape:run spca       only sources with "spca" in the name
// The scheduler runs it every Monday (routes/console.php). For the demo, run it by hand.
class ScrapeSources extends Command
{
    protected $signature = 'scrape:run {name? : Only sources with this text in their name}';

    protected $description = 'Read volunteering listings from the active sources and save new ones as pending';

    // Website -> the class that knows how to read it
    private const SCRAPERS = [
        'www.kecharasoupkitchen.com' => KecharaScraper::class,
        'www.freetreesociety.org' => FreeTreeScraper::class,
        'spca-penang.net' => SpcaPenangScraper::class,
    ];

    public function handle(): int
    {
        $sources = Source::where('active', true)
            ->when($this->argument('name'), fn ($query, $name) => $query->where('name', 'like', "%{$name}%"))
            ->get();

        if ($sources->isEmpty()) {
            $this->warn('No active source found.');
        }

        foreach ($sources as $source) {
            $this->runSource($source);
        }

        return self::SUCCESS;
    }

    // One source = one row in scrape_logs, even when the website is down.
    private function runSource(Source $source): void
    {
        $this->line("Reading {$source->name}...");

        $log = $source->scrapeLogs()->create(['started_at' => now()]);
        $new = 0;
        $skipped = 0;
        $errors = [];

        try {
            $scraper = $this->scraperFor($source);
            $listings = $scraper->scrape($source->base_url);
            $errors = $scraper->errors;

            foreach ($listings as $listing) {
                $this->save($source, $listing) ? $new++ : $skipped++;
            }

            $source->update(['last_scraped_at' => now()]);
        } catch (Throwable $e) {
            $errors[] = $e->getMessage();
        }

        $log->update([
            'finished_at' => now(),
            'successes' => $new,
            'failures' => count($errors),
            'errors' => $errors ? implode("\n", $errors) : null,
        ]);

        $this->info("  {$new} new, {$skipped} skipped (already saved or past), ".count($errors).' failed');

        foreach ($errors as $error) {
            $this->warn("  {$error}");
        }
    }

    private function scraperFor(Source $source): Scraper
    {
        $class = self::SCRAPERS[parse_url($source->base_url, PHP_URL_HOST)] ?? null;

        if (! $class) {
            throw new \RuntimeException('No scraper written for this website yet');
        }

        return new $class;
    }

    // Returns true when a new pending listing was saved.
    private function save(Source $source, array $listing): bool
    {
        // Stored as Malaysia time, same as every other listing
        $startAt = $listing['start_at']->toDateTimeString();

        if ($startAt <= now('Asia/Kuala_Lumpur')->toDateTimeString()) {
            return false;
        }

        $hash = Opportunity::makeHash($source->id, $listing['title'], $startAt, $listing['organiser']);

        // firstOrCreate looks for the hash first: a listing the admin already approved,
        // edited or rejected stays exactly as it is.
        return Opportunity::firstOrCreate(['hash' => $hash], [
            ...$listing,
            'start_at' => $startAt,
            'image_url' => ($listing['image_url'] ?? '') ?: null,
            'source_id' => $source->id,
            'status' => 'pending',
        ])->wasRecentlyCreated;
    }
}
