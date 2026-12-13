<?php

use App\Models\Opportunity;
use App\Models\User;

test('landing page lists published listings only', function () {
    Opportunity::factory()->approved()->create(['title' => 'Beach Clean-Up']);
    Opportunity::factory()->create(['title' => 'Still Pending']);
    Opportunity::factory()->rejected()->create(['title' => 'Was Rejected']);
    Opportunity::factory()->approved()->create(['title' => 'Already Happened', 'start_at' => now()->subDay()]);

    $this->get('/')
        ->assertOk()
        ->assertSee('Beach Clean-Up')
        ->assertDontSee('Still Pending')
        ->assertDontSee('Was Rejected')
        ->assertDontSee('Already Happened');
});

test('cause and state filters narrow the list', function () {
    Opportunity::factory()->approved()->create(['title' => 'Klang Food Bank Shift', 'category' => 'hunger', 'location_text' => 'Klang, Selangor']);
    Opportunity::factory()->approved()->create(['title' => 'Beach Clean-Up', 'category' => 'environment', 'location_text' => 'George Town, Penang']);

    $this->get('/?category=hunger')
        ->assertSee('Klang Food Bank Shift')
        ->assertDontSee('Beach Clean-Up');

    $this->get('/?state=Penang')
        ->assertSee('Beach Clean-Up')
        ->assertDontSee('Klang Food Bank Shift');
});

test('keyword search matches title or organiser', function () {
    Opportunity::factory()->approved()->create(['title' => 'Beach Clean-Up', 'organiser' => 'Green Org']);
    Opportunity::factory()->approved()->create(['title' => 'Food Bank Shift', 'organiser' => 'Kechara']);

    $this->get('/?q=beach')->assertSee('Beach Clean-Up')->assertDontSee('Food Bank Shift');
    $this->get('/?q=kechara')->assertSee('Food Bank Shift')->assertDontSee('Beach Clean-Up');
});

test('sort changes the order', function () {
    Opportunity::factory()->approved()->create(['title' => 'Zebra Walk', 'start_at' => now()->addDays(1)]);
    Opportunity::factory()->approved()->create(['title' => 'Apple Picking', 'start_at' => now()->addDays(5)]);

    $this->get('/')->assertSeeInOrder(['Zebra Walk', 'Apple Picking']);           // soonest first (default)
    $this->get('/?sort=title')->assertSeeInOrder(['Apple Picking', 'Zebra Walk']); // A-Z
});

test('hero shows live counts', function () {
    Opportunity::factory()->approved()->count(3)->create();

    $this->get('/')->assertSee('upcoming listings')->assertViewHas('stats', fn ($stats) => $stats['listings'] === 3);
});

test('details page has breadcrumb and copy link', function () {
    $opportunity = Opportunity::factory()->approved()->create(['category' => 'hunger']);

    $this->get(route('opportunities.show', $opportunity))
        ->assertSee('Breadcrumb', false)
        ->assertSee(route('home', ['category' => 'hunger']), false)
        ->assertSee('Copy link');
});

test('guests can open details and the organiser link, without distance', function () {
    $opportunity = Opportunity::factory()->approved()->create(['registration_url' => 'https://example.org/register/abc']);

    $this->get(route('opportunities.show', $opportunity))
        ->assertOk()
        ->assertSee('https://example.org/register/abc')
        ->assertDontSee('Distance from you')
        ->assertSee('to see how far this is from you');
});

test('guests get 404 for unapproved listing details', function () {
    $opportunity = Opportunity::factory()->create(); // pending

    $this->get(route('opportunities.show', $opportunity))->assertNotFound();
});

test('volunteer sidebar links to the browse page', function () {
    $this->actingAs(User::factory()->create(['role' => 'volunteer']))
        ->get('/dashboard')
        ->assertSee('Browse all')
        ->assertSee(route('browse'));
});

test('browse page keeps the app layout and lists published listings', function () {
    Opportunity::factory()->approved()->create(['title' => 'Beach clean-up', 'start_at' => now()->addWeek()]);

    $this->actingAs(User::factory()->create(['role' => 'volunteer']))
        ->get(route('browse'))
        ->assertOk()
        ->assertSee('Beach clean-up')
        ->assertSee('Preferences'); // sidebar link, only in the app layout
});

test('guests cannot open the browse page', function () {
    $this->get(route('browse'))->assertRedirect(route('login'));
});

test('dashboards greet the user by first name', function () {
    $this->actingAs(User::factory()->create(['role' => 'volunteer', 'name' => 'Aizam Shukor']))
        ->get('/dashboard')
        ->assertSee(', Aizam');

    $this->actingAs(User::factory()->create(['role' => 'admin', 'name' => 'Siti Admin']))
        ->get('/admin')
        ->assertSee(', Siti');
});
