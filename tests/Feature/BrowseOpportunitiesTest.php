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

test('volunteer sidebar links to the listing on the landing page', function () {
    $this->actingAs(User::factory()->create(['role' => 'volunteer']))
        ->get('/dashboard')
        ->assertSee('Browse all')
        ->assertSee(route('home').'#opportunities');
});
