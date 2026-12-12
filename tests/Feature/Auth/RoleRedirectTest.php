<?php

use App\Models\User;

test('admin is redirected to the admin panel after login', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $response = $this->post('/login', [
        'email' => $admin->email,
        'password' => 'password',
    ]);

    $response->assertRedirect(route('admin.dashboard', absolute: false));
});

test('volunteer is redirected to the dashboard after login', function () {
    $volunteer = User::factory()->create(['role' => 'volunteer']);

    $response = $this->post('/login', [
        'email' => $volunteer->email,
        'password' => 'password',
    ]);

    $response->assertRedirect(route('dashboard', absolute: false));
});

test('volunteer cannot open the admin panel', function () {
    $volunteer = User::factory()->create(['role' => 'volunteer']);

    $this->actingAs($volunteer)->get('/admin')->assertForbidden();
});

test('admin can open the admin panel', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)->get('/admin')
        ->assertOk()
        ->assertSee('Review listings');
});

test('only admin can open the users page', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $volunteer = User::factory()->create(['role' => 'volunteer']);

    $this->actingAs($admin)->get('/admin/users')->assertOk()->assertSee('User list coming soon');
    $this->actingAs($volunteer)->get('/admin/users')->assertForbidden();
});

test('admin opening /dashboard is sent to the admin panel', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)->get('/dashboard')
        ->assertRedirect(route('admin.dashboard', absolute: false));
});
