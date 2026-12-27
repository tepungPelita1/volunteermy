<?php

use App\Models\User;

beforeEach(function () {
    $this->admin = User::factory()->create(['role' => 'admin', 'email' => 'boss@example.com']);
    User::factory()->create(['role' => 'volunteer', 'email' => 'vol@example.com']);
    User::factory()->create(['role' => 'organisation', 'email' => 'ngo@example.com'])->organisation()->create([
        'name' => 'Yayasan Contoh', 'registration_type' => 'ros', 'registration_no' => 'PPM-1',
        'certificate_path' => 'certificates/x.pdf', 'phone' => '03-1',
    ]);
    $this->actingAs($this->admin);
});

test('the All tab lists every role', function () {
    $this->get('/admin/users')->assertOk()
        ->assertSee('boss@example.com')->assertSee('vol@example.com')->assertSee('ngo@example.com');
});

test('each tab lists only its role', function (string $role, string $seen, array $hidden) {
    $response = $this->get('/admin/users?role='.$role)->assertOk()->assertSee($seen);
    foreach ($hidden as $email) {
        $response->assertDontSee($email);
    }
})->with([
    ['volunteer', 'vol@example.com', ['boss@example.com', 'ngo@example.com']],
    ['organisation', 'ngo@example.com', ['boss@example.com', 'vol@example.com']],
    ['admin', 'boss@example.com', ['vol@example.com', 'ngo@example.com']],
]);

test('organisation rows link to the review page', function () {
    $this->get('/admin/users?role=organisation')
        ->assertSee('Yayasan Contoh')
        ->assertSee(route('admin.organisations.show', 1), false);
});

test('search is by email and an unknown role shows everyone', function () {
    $this->get('/admin/users?search=vol@')->assertSee('vol@example.com')->assertDontSee('ngo@example.com');
    $this->get('/admin/users?role=abc')->assertOk()->assertSee('ngo@example.com')->assertSee('vol@example.com');
});
