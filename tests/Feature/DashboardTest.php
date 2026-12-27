<?php

use App\Models\Opportunity;
use App\Models\User;
use App\Models\VolunteerPreference;
use Carbon\Carbon;

// Volunteer in Shah Alam, 25 km, likes food + education, free on weekends.
function volunteerInShahAlam(): User
{
    $user = User::factory()->create();
    VolunteerPreference::create([
        'user_id' => $user->id,
        'location_name' => 'Shah Alam',
        'lat' => 3.0733, 'lng' => 101.5185,
        'radius_km' => 25,
        'categories' => ['hunger', 'education'],
        'available_days' => ['sat', 'sun'],
    ]);

    return $user;
}

function nextSaturday(): Carbon
{
    return now()->next(Carbon::SATURDAY)->setTime(9, 0);
}

test('volunteer without preferences is asked to set them', function () {
    $this->actingAs(User::factory()->create())
        ->get('/dashboard')
        ->assertOk()
        ->assertSee('Set your preferences first');
});

test('haversine scope keeps listings inside the radius only', function () {
    // Klang is about 8 km from Shah Alam, Ipoh about 175 km
    $klang = Opportunity::factory()->approved()->create(['lat' => 3.0449, 'lng' => 101.4456]);
    $ipoh = Opportunity::factory()->approved()->create(['lat' => 4.5975, 'lng' => 101.0901]);

    $found = Opportunity::withinRadius(3.0733, 101.5185, 25)->get();

    expect($found->pluck('id')->all())->toBe([$klang->id])
        ->and($found->first()->distance_km)->toBeGreaterThan(7)->toBeLessThan(10);
});

test('top 10 keeps approved, upcoming, nearby listings on the right causes and days', function () {
    $user = volunteerInShahAlam();
    $near = ['lat' => 3.0449, 'lng' => 101.4456, 'start_at' => nextSaturday()];

    Opportunity::factory()->approved()->create([...$near, 'title' => 'Food bank match', 'category' => 'hunger']);
    Opportunity::factory()->approved()->create([...$near, 'title' => 'Wrong cause', 'category' => 'animals']);
    Opportunity::factory()->approved()->create([...$near, 'title' => 'Weekday only', 'category' => 'hunger', 'start_at' => nextSaturday()->addDays(3)]);
    Opportunity::factory()->create([...$near, 'title' => 'Still pending', 'category' => 'hunger']);
    Opportunity::factory()->approved()->create([...$near, 'title' => 'Too far', 'category' => 'hunger', 'lat' => 4.5975, 'lng' => 101.0901]);

    $response = $this->actingAs($user)->get('/dashboard')->assertOk();

    expect($response->viewData('top')->pluck('title')->all())->toBe(['Food bank match']);
    expect($response->viewData('nearby')->pluck('title')->all())
        ->toContain('Food bank match', 'Wrong cause', 'Weekday only')
        ->not->toContain('Still pending', 'Too far');
});

test('top 10 is ordered by fuzzy score and capped at 10', function () {
    $user = volunteerInShahAlam();

    // 12 matching listings; the closest + soonest should rank first
    Opportunity::factory()->approved()->count(11)->create([
        'lat' => 3.20, 'lng' => 101.60, 'category' => 'education', 'start_at' => nextSaturday()->addWeeks(4),
    ]);
    Opportunity::factory()->approved()->create([
        'title' => 'Best match', 'lat' => 3.0740, 'lng' => 101.5190, 'category' => 'education', 'start_at' => nextSaturday(),
    ]);

    $top = $this->actingAs($user)->get('/dashboard')->viewData('top');

    expect($top)->toHaveCount(10)
        ->and($top->first()->title)->toBe('Best match')
        ->and($top->pluck('score')->all())->toBe($top->pluck('score')->sortDesc()->values()->all());
});

test('listings with the same score and distance are ordered by the earliest start', function () {
    $user = volunteerInShahAlam();
    $day = nextSaturday()->addWeeks(6); // more than 30 days away, so the time of day cannot change the score
    $same = ['lng' => 101.4456, 'category' => 'hunger'];

    // The later one is a metre nearer: the card shows the same distance, so the start time decides
    Opportunity::factory()->approved()->create([...$same, 'title' => 'Afternoon', 'lat' => 3.04491, 'start_at' => $day->copy()->setTime(16, 30)]);
    Opportunity::factory()->approved()->create([...$same, 'title' => 'Morning', 'lat' => 3.0449, 'start_at' => $day->copy()->setTime(9, 0)]);

    $top = $this->actingAs($user)->get('/dashboard')->viewData('top');

    expect($top->pluck('score')->unique())->toHaveCount(1)
        ->and($top->pluck('title')->all())->toBe(['Morning', 'Afternoon']);
});

test('a repeating activity takes one place in the top 10 and keeps every date in all nearby', function () {
    $user = volunteerInShahAlam();
    $briefing = ['title' => 'Monthly briefing', 'organiser' => 'Same Organiser', 'location_text' => 'Klang, Selangor', 'lat' => 3.0449, 'lng' => 101.4456, 'category' => 'hunger'];

    foreach ([8, 0, 4] as $weeks) {
        Opportunity::factory()->approved()->create([...$briefing, 'start_at' => nextSaturday()->addWeeks($weeks)]);
    }
    // Same title at another organiser is a different activity
    Opportunity::factory()->approved()->create([...$briefing, 'organiser' => 'Other Organiser', 'start_at' => nextSaturday()->addWeeks(8)]);

    $response = $this->actingAs($user)->get('/dashboard');
    $top = $response->viewData('top');

    expect($top->pluck('organiser')->all())->toBe(['Same Organiser', 'Other Organiser'])
        ->and($top->first()->start_at->toDateString())->toBe(nextSaturday()->toDateString()) // the best date
        ->and($response->viewData('nearby'))->toHaveCount(4);
});

test('details page shows the organiser registration link', function () {
    $opportunity = Opportunity::factory()->approved()->create(['registration_url' => 'https://example.org/register/abc']);

    $this->actingAs(volunteerInShahAlam())
        ->get(route('opportunities.show', $opportunity))
        ->assertOk()
        ->assertSee('https://example.org/register/abc')
        ->assertSee("Register on organiser's site", false);
});

test('pending listings are not public', function () {
    $opportunity = Opportunity::factory()->create();

    $this->actingAs(volunteerInShahAlam())
        ->get(route('opportunities.show', $opportunity))
        ->assertNotFound();
});

test('a listing leaves the top 10 once it has started in Malaysian time', function () {
    $user = volunteerInShahAlam();
    Opportunity::factory()->approved()->create([
        'title' => 'Morning food bank', 'lat' => 3.0449, 'lng' => 101.4456, 'category' => 'hunger', 'start_at' => '2027-01-02 09:00:00',
    ]);

    $this->travelTo(Carbon::parse('2027-01-02 08:00', 'Asia/Kuala_Lumpur'));
    expect($this->actingAs($user)->get('/dashboard')->viewData('top'))->toHaveCount(1);

    $this->travelTo(Carbon::parse('2027-01-02 10:00', 'Asia/Kuala_Lumpur'));
    expect($this->actingAs($user)->get('/dashboard')->viewData('top'))->toHaveCount(0);
});
