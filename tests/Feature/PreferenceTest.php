<?php

use App\Models\User;

function validPreference(array $override = []): array
{
    return array_merge([
        'location_name' => 'Shah Alam',
        'lat' => 3.0733,
        'lng' => 101.5185,
        'radius_km' => 25,
        'categories' => ['hunger', 'education'],
        'available_days' => ['sat', 'sun'],
    ], $override);
}

test('volunteer can open the preferences page', function () {
    $this->actingAs(User::factory()->create())
        ->get('/preferences')
        ->assertOk()
        ->assertSee('Travel radius');
});

test('guest is sent to login', function () {
    $this->get('/preferences')->assertRedirect('/login');
});

test('saving creates one preference row, saving again updates it', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->put('/preferences', validPreference())
        ->assertRedirect('/preferences')
        ->assertSessionHas('status');

    $this->actingAs($user)->put('/preferences', validPreference(['location_name' => 'Ipoh', 'radius_km' => 40]));

    expect($user->preference()->count())->toBe(1)
        ->and($user->fresh()->preference->location_name)->toBe('Ipoh')
        ->and($user->fresh()->preference->radius_km)->toBe(40)
        ->and($user->fresh()->preference->categories)->toBe(['hunger', 'education']);
});

test('bad input is rejected', function () {
    $this->actingAs(User::factory()->create())
        ->put('/preferences', validPreference([
            'radius_km' => 999,
            'categories' => ['not-a-category'],
            'available_days' => [],
        ]))
        ->assertSessionHasErrors(['radius_km', 'categories.0', 'available_days']);
});
