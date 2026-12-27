<?php

use App\Models\Opportunity;
use App\Models\Source;
use App\Models\User;

test('seeder fills every phase 2 table', function () {
    $this->seed();

    expect(Source::count())->toBe(4) // 3 real websites + 1 for the sample listings
        ->and(Opportunity::count())->toBe(32) // 25 random + 7 Phase 6 demo listings
        ->and(Opportunity::where('status', 'approved')->count())->toBe(25);

    $volunteer = User::where('email', 'volunteer@volunteermy.test')->first();
    expect($volunteer->preference->categories)->toBe(['hunger', 'education', 'community']);
});

test('a source has many opportunities and scrape logs', function () {
    $source = Source::factory()->create();
    Opportunity::factory()->count(2)->for($source)->create();
    $source->scrapeLogs()->create(['started_at' => now(), 'successes' => 2]);

    expect($source->opportunities)->toHaveCount(2)
        ->and($source->scrapeLogs)->toHaveCount(1)
        ->and($source->opportunities->first()->source->is($source))->toBeTrue();
});

test('the same listing cannot be saved twice', function () {
    $opportunity = Opportunity::factory()->create();

    Opportunity::factory()->create(['hash' => $opportunity->hash]);
})->throws(Illuminate\Database\QueryException::class);
