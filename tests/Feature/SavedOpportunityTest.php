<?php

use App\Models\Opportunity;
use App\Models\User;

test('volunteer can save and unsave a listing', function () {
    $user = User::factory()->create(['role' => 'volunteer']);
    $opportunity = Opportunity::factory()->approved()->create();

    $this->actingAs($user)->post(route('saved.store', $opportunity))->assertRedirect();
    $this->assertDatabaseHas('saved_opportunities', ['user_id' => $user->id, 'opportunity_id' => $opportunity->id]);

    $this->actingAs($user)->delete(route('saved.destroy', $opportunity))->assertRedirect();
    $this->assertDatabaseMissing('saved_opportunities', ['user_id' => $user->id, 'opportunity_id' => $opportunity->id]);
});

test('saving twice keeps one row', function () {
    $user = User::factory()->create(['role' => 'volunteer']);
    $opportunity = Opportunity::factory()->approved()->create();

    $this->actingAs($user)->post(route('saved.store', $opportunity));
    $this->actingAs($user)->post(route('saved.store', $opportunity));

    expect($user->savedOpportunities()->count())->toBe(1);
});

test('saved page lists only my saved listings', function () {
    $user = User::factory()->create(['role' => 'volunteer']);
    $mine = Opportunity::factory()->approved()->create(['title' => 'Saved By Me']);
    Opportunity::factory()->approved()->create(['title' => 'Not Saved']);
    $user->savedOpportunities()->attach($mine);

    $this->actingAs($user)->get(route('saved.index'))
        ->assertOk()
        ->assertSee('Saved By Me')
        ->assertDontSee('Not Saved');
});

test('guests are sent to login', function () {
    $opportunity = Opportunity::factory()->approved()->create();

    $this->post(route('saved.store', $opportunity))->assertRedirect(route('login'));
    $this->get(route('saved.index'))->assertRedirect(route('login'));
});

test('pending listings cannot be saved', function () {
    $user = User::factory()->create(['role' => 'volunteer']);
    $opportunity = Opportunity::factory()->create(); // pending

    $this->actingAs($user)->post(route('saved.store', $opportunity))->assertNotFound();
});
