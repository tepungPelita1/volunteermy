<?php

use App\Models\Opportunity;
use App\Models\User;

// Listing on a fixed day next month, so the dates never go past
function listingOn(int $day, string $title, int $hour = 9): Opportunity
{
    return Opportunity::factory()->approved()->create([
        'title' => $title,
        'start_at' => now()->addMonthNoOverflow()->startOfMonth()->day($day)->setTime($hour, 0),
    ]);
}

beforeEach(function () {
    $this->user = User::factory()->create(['role' => 'volunteer']);
});

test('volunteer can add and remove a listing', function () {
    $listing = listingOn(10, 'Beach Cleanup');

    $this->actingAs($this->user)->post(route('calendar.store', $listing))->assertRedirect();
    $this->assertDatabaseHas('calendar_entries', ['user_id' => $this->user->id, 'opportunity_id' => $listing->id]);

    $this->actingAs($this->user)->delete(route('calendar.destroy', $listing))->assertRedirect();
    $this->assertDatabaseCount('calendar_entries', 0);
});

test('adding twice keeps one row', function () {
    $listing = listingOn(10, 'Beach Cleanup');

    $this->actingAs($this->user)->post(route('calendar.store', $listing));
    $this->actingAs($this->user)->post(route('calendar.store', $listing));

    $this->assertDatabaseCount('calendar_entries', 1);
});

test('same day needs confirmation, even at another hour', function () {
    $this->user->calendarOpportunities()->attach(listingOn(10, 'Beach Cleanup'));
    $second = listingOn(10, 'Food Bank', 15);

    // Details page warns and offers "Add anyway"
    $this->actingAs($this->user)->get(route('opportunities.show', $second))
        ->assertSee('Same day in your calendar')->assertSee('Beach Cleanup')->assertSee('Add anyway');

    $this->actingAs($this->user)->post(route('calendar.store', $second));
    $this->assertDatabaseCount('calendar_entries', 1);

    $this->actingAs($this->user)->post(route('calendar.store', $second), ['confirm' => 1]);
    $this->assertDatabaseCount('calendar_entries', 2);
});

test('another day or another volunteer is not a clash', function () {
    $this->user->calendarOpportunities()->attach(listingOn(11, 'Next Day'));
    User::factory()->create()->calendarOpportunities()->attach(listingOn(10, 'Not Mine'));

    expect($this->user->clashesWith(listingOn(10, 'Food Bank')))->toBeEmpty();
});

test('calendar shows my listings in their month and marks clashes', function () {
    $first = listingOn(10, 'Beach Cleanup');
    $this->user->calendarOpportunities()->attach([$first->id, listingOn(10, 'Food Bank', 15)->id]);
    listingOn(12, 'Not Added');

    $this->actingAs($this->user)->get(route('calendar.index', ['month' => $first->start_at->format('Y-m')]))
        ->assertOk()
        ->assertSee($first->start_at->format('F Y'))
        ->assertSee('Beach Cleanup')->assertSee('Food Bank')
        ->assertSee('Clashes with another activity that day')
        ->assertDontSee('Not Added');
});

test('free days from preferences and days of other months are labelled', function () {
    $this->actingAs($this->user)->get('/calendar?month=2026-12')
        ->assertSee('30 Nov')->assertSee('1 Jan')->assertDontSee('Your free days');

    $this->user->preference()->create([
        'location_name' => 'Shah Alam', 'lat' => 3.07, 'lng' => 101.51, 'radius_km' => 25,
        'categories' => ['hunger'], 'available_days' => ['sat'],
    ]);

    $this->actingAs($this->user->fresh())->get('/calendar?month=2026-12')->assertSee('Your free days');
});

test('a bad month falls back to the current month', function (string $month) {
    $this->actingAs($this->user)->get('/calendar?month='.$month)
        ->assertOk()->assertSee(now('Asia/Kuala_Lumpur')->format('F Y'));
})->with(['abc', '2026-13', '']);

test('pending and past listings cannot be added', function () {
    $pending = Opportunity::factory()->create();
    $past = Opportunity::factory()->approved()->create(['start_at' => now()->subDay()]);

    $this->actingAs($this->user)->post(route('calendar.store', $pending))->assertNotFound();
    $this->actingAs($this->user)->post(route('calendar.store', $past))->assertNotFound();
});

test('guests are sent to login', function () {
    $listing = listingOn(10, 'Beach Cleanup');

    $this->get(route('opportunities.show', $listing))->assertSee('Log in to add to calendar');
    $this->post(route('calendar.store', $listing))->assertRedirect(route('login'));
    $this->get(route('calendar.index'))->assertRedirect(route('login'));
});
