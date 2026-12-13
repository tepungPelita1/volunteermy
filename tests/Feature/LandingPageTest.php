<?php

use App\Models\User;

test('guests see the landing page with sign up and log in', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('Volunteer where you live.')
        ->assertSee(route('register'))
        ->assertSee(route('login'))
        ->assertSee('Food & Hunger'); // a cause tile from config/categories.php (escaped)
});

test('logged-in users get a link to their own dashboard', function () {
    $this->actingAs(User::factory()->create(['role' => 'volunteer']))
        ->get('/')
        ->assertSee('Go to dashboard')
        ->assertSee(route('dashboard'));

    $this->actingAs(User::factory()->create(['role' => 'admin']))
        ->get('/')
        ->assertSee(route('admin.dashboard'));
});

test('cause tiles show a photo, the listing count and link to the filter', function () {
    \App\Models\Opportunity::factory()->approved()->count(2)->create(['category' => 'hunger', 'start_at' => now()->addWeek()]);

    $this->get('/')
        ->assertSee(asset('images/categories/hunger.jpg'))
        ->assertSee('2 listings')
        ->assertSee(route('home', ['category' => 'hunger']).'#opportunities', false);
});

test('hero shows the square-grid map of Malaysia with the KL tag', function () {
    $this->get('/')
        ->assertSee(asset('images/malaysia-map.svg'))
        ->assertSee('Soup Kitchen Server');
});
