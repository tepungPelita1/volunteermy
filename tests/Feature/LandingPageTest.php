<?php

use App\Models\User;

test('guests see the landing page with sign up and log in', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('Volunteer where you live.')
        ->assertSee(route('register'))
        ->assertSee(route('login'))
        ->assertSee('Food & Hunger', false); // a cause tile from config/categories.php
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
