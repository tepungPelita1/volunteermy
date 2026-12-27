<?php

use App\Models\Opportunity;
use App\Models\ScrapeLog;
use App\Models\Source;
use App\Models\User;

test('sources page lists every source with its listing count', function () {
    $source = Source::factory()->create(['name' => 'Deedmob Malaysia']);
    Opportunity::factory()->count(2)->for($source)->create();

    $this->actingAs(User::factory()->create(['role' => 'admin']))
        ->get('/admin/sources')
        ->assertOk()
        ->assertSee('Deedmob Malaysia')
        ->assertSeeInOrder(['Deedmob Malaysia', 'On', '2']);
});

test('scrape logs page shows statistics and runs', function () {
    $source = Source::factory()->create(['name' => 'Time Auction KL']);
    ScrapeLog::create([
        'source_id' => $source->id,
        'started_at' => now(),
        'finished_at' => now()->addMinute(),
        'successes' => 7,
        'failures' => 1,
        'errors' => 'HTTP 403 Forbidden',
    ]);

    $this->actingAs(User::factory()->create(['role' => 'admin']))
        ->get('/admin/scrape-logs')
        ->assertOk()
        ->assertSee('Scraped OK')
        ->assertSee('Time Auction KL')
        ->assertSee('HTTP 403 Forbidden');
});

test('users page lists accounts and preference status', function () {
    User::factory()->create(['name' => 'Nur Aisyah', 'role' => 'volunteer']);

    $this->actingAs(User::factory()->create(['role' => 'admin']))
        ->get('/admin/users')
        ->assertOk()
        ->assertSee('Nur Aisyah')
        ->assertSee('Preferences not set yet');
});

test('volunteers cannot open the admin pages', function (string $url) {
    $this->actingAs(User::factory()->create(['role' => 'volunteer']))
        ->get($url)
        ->assertForbidden();
})->with(['/admin/sources', '/admin/scrape-logs', '/admin/users']);
