<?php

use App\Models\Opportunity;
use App\Models\User;

test('listing with its own image uses it', function () {
    $opportunity = Opportunity::factory()->make(['image_url' => 'https://example.org/photo.jpg']);

    expect($opportunity->cover_image)->toBe('https://example.org/photo.jpg');
});

test('listing without an image falls back to the cause photo', function () {
    $opportunity = Opportunity::factory()->make(['image_url' => null, 'category' => 'hunger']);

    expect($opportunity->cover_image)->toBe(asset('images/categories/hunger.jpg'));
});

test('every category has a photo file', function () {
    foreach (array_keys(config('categories')) as $slug) {
        expect(public_path("images/categories/{$slug}.jpg"))->toBeFile();
    }
});

test('cards and details show the cover image', function () {
    $opportunity = Opportunity::factory()->approved()->create(['image_url' => 'https://example.org/photo.jpg']);

    $this->get('/')->assertSee('https://example.org/photo.jpg', false);
    $this->get(route('opportunities.show', $opportunity))->assertSee('https://example.org/photo.jpg', false);
});

test('admin can set an image url and invalid urls are rejected', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $opportunity = Opportunity::factory()->create();
    $fields = $opportunity->only(['title', 'organiser', 'location_text', 'category', 'registration_url'])
        + ['start_at' => $opportunity->start_at->format('Y-m-d H:i:s')];

    $this->actingAs($admin)
        ->put(route('admin.opportunities.update', $opportunity), $fields + ['image_url' => 'not a url'])
        ->assertSessionHasErrors('image_url');

    $this->actingAs($admin)
        ->put(route('admin.opportunities.update', $opportunity), $fields + ['image_url' => 'https://example.org/photo.jpg'])
        ->assertSessionHasNoErrors();

    expect($opportunity->fresh()->image_url)->toBe('https://example.org/photo.jpg');
});
