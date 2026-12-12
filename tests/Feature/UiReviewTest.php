<?php

use App\Models\Opportunity;
use App\Models\User;
use App\Models\VolunteerPreference;
use App\Services\FuzzyRanker;

test('hero buttons follow who is logged in', function () {
    $this->get('/')->assertSee('Find opportunities near me')->assertSee('I have an account');

    $this->actingAs(User::factory()->create(['role' => 'volunteer']))
        ->get('/')->assertSee('See my top 10')->assertDontSee('I have an account');

    $this->actingAs(User::factory()->create(['role' => 'admin']))
        ->get('/')->assertSee('Review listings')->assertDontSee('Find opportunities near me');
});

test('saving shows a toast', function () {
    $user = User::factory()->create(['role' => 'volunteer']);
    $opportunity = Opportunity::factory()->approved()->create();

    $this->actingAs($user)->from('/')->followingRedirects()
        ->post(route('saved.store', $opportunity))
        ->assertSee('Saved. Find it under Saved.');
});

test('missing listing shows the custom 404 page', function () {
    $this->get('/opportunities/999999')
        ->assertNotFound()
        ->assertSee('Page not found')
        ->assertDontSee('Browse listings');
});

test('volunteer opening admin sees the custom 403 page', function () {
    $this->actingAs(User::factory()->create(['role' => 'volunteer']))
        ->get('/admin/users')
        ->assertForbidden()
        ->assertSee('No access');
});

test('fuzzy explain picks the strongest sets', function () {
    $ranker = new FuzzyRanker;

    expect($ranker->explain(1, 25, 1))->toBe(['distance' => 'near', 'time' => 'soon'])
        ->and($ranker->explain(25, 25, 40))->toBe(['distance' => 'far', 'time' => 'later']);
});

test('top 10 cards say why they match', function () {
    $user = User::factory()->create(['role' => 'volunteer']);
    VolunteerPreference::create([
        'user_id' => $user->id, 'location_name' => 'Shah Alam', 'lat' => 3.0733, 'lng' => 101.5185,
        'radius_km' => 25, 'categories' => ['hunger'], 'available_days' => ['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun'],
    ]);
    Opportunity::factory()->approved()->create([
        'category' => 'hunger', 'lat' => 3.0740, 'lng' => 101.5190, 'start_at' => now()->addDays(2),
    ]);

    $this->actingAs($user)->get('/dashboard')
        ->assertSee('Why this match')
        ->assertSee('Near you')
        ->assertSee('Happening soon')
        ->assertSee('Your cause');
});
