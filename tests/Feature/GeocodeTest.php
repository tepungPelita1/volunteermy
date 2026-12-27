<?php

use App\Models\Opportunity;
use App\Models\User;
use Illuminate\Support\Facades\Http;

// Never calls the real API: Http::fake() answers instead.
beforeEach(function () {
    Http::preventStrayRequests();
    $this->user = User::factory()->create();
});

function fakePlace(): array
{
    return ['display_name' => 'Seksyen 7, Shah Alam, Petaling, Selangor, 40000, Malaysia', 'lat' => '3.0746763', 'lon' => '101.4869276'];
}

test('an address becomes coordinates, and the same address is asked only once', function () {
    Http::fake(['*' => Http::response([fakePlace()])]);

    $this->actingAs($this->user)->getJson('/geocode?q=Seksyen 7, Shah Alam')->assertOk()->assertExactJson([[
        'name' => 'Seksyen 7, Shah Alam',
        'address' => 'Seksyen 7, Shah Alam, Petaling, Selangor, 40000, Malaysia',
        'lat' => 3.0746763,
        'lng' => 101.4869276,
    ]]);
    $this->getJson('/geocode?q=seksyen 7,  shah alam')->assertOk()->assertJsonCount(1);

    Http::assertSentCount(1);
    Http::assertSent(fn ($request) => $request['countrycodes'] === 'my' && $request->hasHeader('User-Agent', 'StudentProjectBot/1.0'));
});

test('no more than one API request per second', function () {
    Http::fake(['*' => Http::response([])]);

    $this->actingAs($this->user)->getJson('/geocode?q=first place')->assertOk()->assertExactJson([]);
    $this->getJson('/geocode?q=second place')->assertStatus(503);

    Http::assertSentCount(1);
});

test('when the API is down the user gets a message, and the failure is not cached', function () {
    Http::fakeSequence()->push('', 500)->push([fakePlace()]);

    $this->actingAs($this->user)->getJson('/geocode?q=Seksyen 7')->assertStatus(503)->assertJsonStructure(['message']);
    $this->travel(2)->seconds();
    $this->getJson('/geocode?q=Seksyen 7')->assertOk()->assertJsonCount(1);
});

test('only logged-in users can search, with a real query', function () {
    $this->getJson('/geocode?q=Shah Alam')->assertUnauthorized();
    $this->actingAs($this->user)->getJson('/geocode?q=ab')->assertUnprocessable();
});

test('preferences save a searched address', function () {
    $this->actingAs($this->user)->put('/preferences', [
        'location_name' => 'Seksyen 7, Shah Alam', 'lat' => 3.0746763, 'lng' => 101.4869276,
        'radius_km' => 25, 'categories' => ['hunger'], 'available_days' => ['sat'],
    ])->assertSessionHasNoErrors();

    expect($this->user->fresh()->preference)->location_name->toBe('Seksyen 7, Shah Alam')->lat->toBe(3.0746763);
    $this->get('/preferences')->assertOk()->assertSee('Seksyen 7, Shah Alam');
});

test('an organisation listing uses the pin, and refuses one outside Malaysia', function () {
    $user = User::factory()->create(['role' => 'organisation']);
    $user->organisation()->create([
        'name' => 'Yayasan Peta', 'registration_type' => 'ros', 'registration_no' => 'PPM-MAP',
        'certificate_path' => 'certificates/x.pdf', 'phone' => '03-1', 'status' => 'approved',
    ]);
    $form = [
        'title' => 'Beach Cleanup', 'description' => 'Bring gloves.', 'start_at' => now()->addDays(10)->format('Y-m-d').'T09:00',
        'category' => 'environment', 'place' => 'Dewan MBSA', 'town' => 'Shah Alam', 'registration_url' => 'https://forms.gle/abc',
    ];

    $this->actingAs($user)->post('/org/opportunities', [...$form, 'lat' => 51.5, 'lng' => -0.1])->assertSessionHasErrors(['lat', 'lng']);
    $this->post('/org/opportunities', [...$form, 'lat' => 3.0473446, 'lng' => 101.50306])->assertSessionHasNoErrors();

    expect(Opportunity::sole())->lat->toBe(3.0473446)->lng->toBe(101.50306)->location_text->toBe('Dewan MBSA, Shah Alam, Selangor');
});
