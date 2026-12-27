<?php

use App\Models\Opportunity;
use App\Models\Organisation;
use App\Models\User;

function orgWithStatus(string $status = 'approved', string $number = 'PPM-1'): Organisation
{
    return User::factory()->create(['role' => 'organisation'])->organisation()->create([
        'name' => "Yayasan {$number}", 'registration_type' => 'ros', 'registration_no' => $number,
        'certificate_path' => 'certificates/x.pdf', 'phone' => '03-1', 'status' => $status,
    ]);
}

function listingForm(array $changes = []): array
{
    return array_merge([
        'title' => 'Beach Cleanup',
        'description' => 'Bring gloves.',
        'start_at' => now()->addDays(10)->format('Y-m-d').'T09:00',
        'category' => 'environment',
        'place' => 'Dewan MBSA',
        'town' => 'Shah Alam',
        'registration_url' => 'https://forms.gle/abc',
    ], $changes);
}

beforeEach(function () {
    $this->org = orgWithStatus();
    $this->admin = User::factory()->create(['role' => 'admin']);
});

test('approved organisation posts a listing, which waits for review', function () {
    $this->actingAs($this->org->user)->get('/org/opportunities/create')->assertOk();
    $this->post('/org/opportunities', listingForm(['status' => 'approved', 'organiser' => 'Someone Else']))
        ->assertRedirect(route('org.opportunities.index'));

    $listing = Opportunity::sole();
    expect($listing->status)->toBe('pending')
        ->and($listing->organiser)->toBe('Yayasan PPM-1')
        ->and($listing->organisation_id)->toBe($this->org->id)
        ->and($listing->source_id)->toBeNull()
        ->and($listing->location_text)->toBe('Dewan MBSA, Shah Alam, Selangor')
        ->and($listing->lat)->toBe(3.0733);

    $this->get('/org/opportunities')->assertSee('Beach Cleanup')->assertSee('pending');
    $this->get(route('opportunities.show', $listing))->assertNotFound();
});

test('admin approves it and it reaches the public page and the Top 10', function () {
    $this->actingAs($this->org->user)->post('/org/opportunities', listingForm());
    $listing = Opportunity::sole();

    $this->actingAs($this->admin)->get('/admin?source=organisations')->assertOk()->assertSee('Beach Cleanup');
    $this->actingAs($this->admin)->get(route('admin.opportunities.edit', $listing))->assertOk()->assertSee('Yayasan PPM-1');
    $this->actingAs($this->admin)->patch(route('admin.opportunities.status', $listing), ['status' => 'approved']);

    $this->get('/?state=Selangor')->assertSee('Beach Cleanup');

    $volunteer = User::factory()->create(['role' => 'volunteer']);
    $volunteer->preference()->create([
        'location_name' => 'Klang', 'lat' => 3.0449, 'lng' => 101.4456, 'radius_km' => 25,
        'categories' => ['environment'], 'available_days' => ['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun'],
    ]);
    $this->actingAs($volunteer)->get('/dashboard')->assertSee('Beach Cleanup');
});

test('rejecting an organisation listing needs a reason the organisation can read', function () {
    $this->actingAs($this->org->user)->post('/org/opportunities', listingForm());
    $url = route('admin.opportunities.status', Opportunity::sole());

    $this->actingAs($this->admin)->patch($url, ['status' => 'rejected'])->assertSessionHasErrors('rejection_reason');
    $this->actingAs($this->admin)->patch($url, ['status' => 'rejected', 'rejection_reason' => 'Say what to bring']);
    $this->actingAs($this->org->user)->get('/org/opportunities')->assertSee('Say what to bring');
});

test('editing a public listing sends it back for review', function () {
    $this->actingAs($this->org->user)->post('/org/opportunities', listingForm());
    $listing = Opportunity::sole();
    $listing->update(['status' => 'approved']);

    $this->get(route('org.opportunities.edit', $listing))->assertOk()->assertSee('value="Dewan MBSA"', false);
    $this->put(route('org.opportunities.update', $listing), listingForm(['title' => 'River Cleanup', 'town' => 'Kuala Lumpur']));

    expect($listing->fresh())->status->toBe('pending')->title->toBe('River Cleanup')
        ->location_text->toBe('Dewan MBSA, Kuala Lumpur');
});

test('an organisation cannot touch other listings', function () {
    $other = orgWithStatus(number: 'PPM-2');
    $this->actingAs($other->user)->post('/org/opportunities', listingForm());
    $theirs = Opportunity::sole();
    $scraped = Opportunity::factory()->create();

    $this->actingAs($this->org->user)->get('/org/opportunities')->assertDontSee('Beach Cleanup');
    foreach ([$theirs, $scraped] as $listing) {
        $this->get(route('org.opportunities.edit', $listing))->assertForbidden();
        $this->put(route('org.opportunities.update', $listing), listingForm())->assertForbidden();
        $this->delete(route('org.opportunities.destroy', $listing))->assertForbidden();
    }
    $this->assertDatabaseCount('opportunities', 2);
});

test('only approved organisations can post', function (string $status) {
    $this->actingAs(orgWithStatus($status, 'PPM-9')->user)
        ->post('/org/opportunities', listingForm())->assertRedirect(route('org.dashboard'));
    $this->assertDatabaseCount('opportunities', 0);
})->with(['pending', 'rejected']);

test('volunteers cannot post', function () {
    $this->actingAs(User::factory()->create(['role' => 'volunteer']))->post('/org/opportunities', listingForm())->assertForbidden();
});

test('bad input is refused', function (string $field, string $value) {
    $this->actingAs($this->org->user)->post('/org/opportunities', listingForm([$field => $value]))->assertSessionHasErrors($field);
})->with([
    ['title', ''], ['start_at', '2020-01-01T09:00'], ['category', 'abc'], ['town', 'Atlantis'],
    ['registration_url', 'javascript:alert(1)'],
]);

test('the same title and time cannot be posted twice, but can be saved again', function () {
    $this->actingAs($this->org->user)->post('/org/opportunities', listingForm());
    $this->post('/org/opportunities', listingForm())->assertSessionHasErrors('title');
    $this->put(route('org.opportunities.update', Opportunity::sole()), listingForm(['description' => 'New text']))->assertSessionHasNoErrors();
});

test('withdrawing an approval takes its public listings down', function () {
    $this->actingAs($this->org->user)->post('/org/opportunities', listingForm());
    Opportunity::sole()->update(['status' => 'approved']);

    $this->actingAs($this->admin)->patch(route('admin.organisations.status', $this->org), ['status' => 'rejected', 'rejection_reason' => 'Fake certificate']);

    expect(Opportunity::sole()->status)->toBe('pending');
});

test('an organisation deletes its own listing', function () {
    $this->actingAs($this->org->user)->post('/org/opportunities', listingForm());
    $this->delete(route('org.opportunities.destroy', Opportunity::sole()))->assertRedirect();
    $this->assertDatabaseCount('opportunities', 0);
});
