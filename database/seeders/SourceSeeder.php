<?php

namespace Database\Seeders;

use App\Models\Source;
use Illuminate\Database\Seeder;

class SourceSeeder extends Seeder
{
    public function run(): void
    {
        $deedmob = Source::create([
            'name' => 'Deedmob Malaysia',
            'base_url' => 'https://www.volunteer.deedmob.com',
            'selector_config' => ['type' => 'json-embedded', 'list' => 'a.opportunity-card'],
            'active' => true,
            'last_scraped_at' => now()->subHours(3),
        ]);

        $timeAuction = Source::create([
            'name' => 'Time Auction KL',
            'base_url' => 'https://www.timeauction.org/opportunities/kuala-lumpur',
            'selector_config' => ['type' => 'html', 'list' => '.opportunity', 'title' => 'h3'],
            'active' => true,
            'last_scraped_at' => now()->subDay(),
        ]);

        Source::create([
            'name' => 'Idealist (Malaysia)',
            'base_url' => 'https://www.idealist.org',
            'selector_config' => null,
            'active' => false, // JS-rendered, not scraped yet
            'last_scraped_at' => null,
        ]);

        // A few past runs so the admin statistics have numbers.
        $deedmob->scrapeLogs()->createMany([
            ['started_at' => now()->subDay()->subHours(3), 'finished_at' => now()->subDay()->subHours(3)->addMinutes(2), 'successes' => 12, 'failures' => 1, 'errors' => 'Listing 57003: missing date'],
            ['started_at' => now()->subHours(3), 'finished_at' => now()->subHours(3)->addMinutes(2), 'successes' => 9, 'failures' => 0, 'errors' => null],
        ]);

        $timeAuction->scrapeLogs()->create([
            'started_at' => now()->subDay(),
            'finished_at' => now()->subDay()->addSeconds(5),
            'successes' => 0,
            'failures' => 1,
            'errors' => 'HTTP 403 Forbidden',
        ]);
    }
}
