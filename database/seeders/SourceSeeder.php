<?php

namespace Database\Seeders;

use App\Models\Source;
use Illuminate\Database\Seeder;

// The three real websites that scrape:run reads. Each one has its own class in app/Services/Scrapers.
// Safe to run again on a filled database: php artisan db:seed --class=SourceSeeder
class SourceSeeder extends Seeder
{
    public function run(): void
    {
        $sources = [
            'Kechara Soup Kitchen' => 'https://www.kecharasoupkitchen.com/volunteer/',
            'Free Tree Society' => 'https://www.freetreesociety.org/activities',
            'SPCA Penang' => 'https://spca-penang.net/upcoming-events/',
        ];

        foreach ($sources as $name => $url) {
            Source::firstOrCreate(['base_url' => $url], ['name' => $name, 'active' => true]);
        }
    }
}
