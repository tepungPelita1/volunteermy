<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

test('password can be updated', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->from('/profile')
        ->put('/password', [
            'current_password' => 'password',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect('/profile');

    $this->assertTrue(Hash::check('new-password', $user->refresh()->password));
});

test('correct password must be provided to update password', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->from('/profile')
        ->put('/password', [
            'current_password' => 'wrong-password',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ]);

    $response
        ->assertSessionHasErrorsIn('updatePassword', 'current_password')
        ->assertRedirect('/profile');
});

test('password form tells the browser which account it belongs to', function () {
    $user = User::factory()->create();

    $html = $this->actingAs($user)->get('/profile')->assertOk()->getContent();

    // Only the update password form, not the profile form that also has an email field.
    $form = str($html)->after('action="'.route('password.update').'"')->before('</form>');

    expect((string) $form)
        ->toContain('autocomplete="username"')
        ->toContain('value="'.$user->email.'"');
});
