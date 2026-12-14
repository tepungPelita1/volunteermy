<?php

use App\Models\Opportunity;
use App\Models\User;

function admin(): User
{
    return User::factory()->create(['role' => 'admin']);
}

test('pending tab lists only pending listings, with counts', function () {
    Opportunity::factory()->create(['title' => 'Pending One']);
    Opportunity::factory()->approved()->create(['title' => 'Approved One']);

    $this->actingAs(admin())->get('/admin')
        ->assertOk()
        ->assertSee('Pending One')
        ->assertDontSee('Approved One');
});

test('status tab, search and category filters narrow the list', function () {
    Opportunity::factory()->approved()->create(['title' => 'Beach Clean-Up', 'category' => 'environment']);
    Opportunity::factory()->approved()->create(['title' => 'Soup Kitchen Server', 'category' => 'hunger']);

    $this->actingAs(admin())->get('/admin?status=approved&search=beach')
        ->assertSee('Beach Clean-Up')
        ->assertDontSee('Soup Kitchen Server');

    $this->actingAs(admin())->get('/admin?status=approved&category=hunger')
        ->assertSee('Soup Kitchen Server')
        ->assertDontSee('Beach Clean-Up');
});

test('admin can approve and reject', function () {
    $opportunity = Opportunity::factory()->create();

    $this->actingAs(admin())
        ->patch(route('admin.opportunities.status', $opportunity), ['status' => 'approved'])
        ->assertSessionHas('status');
    expect($opportunity->fresh()->status)->toBe('approved');

    $this->actingAs(admin())
        ->patch(route('admin.opportunities.status', $opportunity), ['status' => 'rejected']);
    expect($opportunity->fresh()->status)->toBe('rejected');
});

test('status must be approved or rejected', function () {
    $opportunity = Opportunity::factory()->create();

    $this->actingAs(admin())
        ->patch(route('admin.opportunities.status', $opportunity), ['status' => 'deleted'])
        ->assertSessionHasErrors('status');
    expect($opportunity->fresh()->status)->toBe('pending');
});

test('admin can edit a listing', function () {
    $opportunity = Opportunity::factory()->create();

    $this->actingAs(admin())->get(route('admin.opportunities.edit', $opportunity))
        ->assertOk()
        ->assertSee($opportunity->title);

    $this->actingAs(admin())->put(route('admin.opportunities.update', $opportunity), [
        'title' => 'Fixed Title',
        'organiser' => 'MAD Movement',
        'start_at' => '2026-12-20T09:00',
        'location_text' => 'Shah Alam, Selangor',
        'lat' => 3.0733,
        'lng' => 101.5185,
        'category' => 'education',
        'registration_url' => 'https://example.org/register/fixed',
    ])->assertRedirect(route('admin.dashboard', ['status' => 'pending']));

    expect($opportunity->fresh())
        ->title->toBe('Fixed Title')
        ->category->toBe('education');
});

test('bad edit input is rejected', function () {
    $opportunity = Opportunity::factory()->create();

    $this->actingAs(admin())->put(route('admin.opportunities.update', $opportunity), [
        'title' => '',
        'category' => 'not-a-category',
        'registration_url' => 'not a url',
    ])->assertSessionHasErrors(['title', 'category', 'registration_url', 'organiser', 'start_at']);
});

test('volunteer cannot review listings', function () {
    $opportunity = Opportunity::factory()->create();
    $volunteer = User::factory()->create();

    $this->actingAs($volunteer)->get(route('admin.opportunities.edit', $opportunity))->assertForbidden();
    $this->actingAs($volunteer)
        ->patch(route('admin.opportunities.status', $opportunity), ['status' => 'approved'])
        ->assertForbidden();
    expect($opportunity->fresh()->status)->toBe('pending');
});

test('admin can delete a rejected listing', function () {
    $opportunity = Opportunity::factory()->rejected()->create();

    $this->actingAs(admin())
        ->delete(route('admin.opportunities.destroy', $opportunity))
        ->assertRedirect();

    $this->assertDatabaseMissing('opportunities', ['id' => $opportunity->id]);
});

test('volunteer cannot delete a listing', function () {
    $opportunity = Opportunity::factory()->create();

    $this->actingAs(User::factory()->create())
        ->delete(route('admin.opportunities.destroy', $opportunity))
        ->assertForbidden();

    $this->assertDatabaseHas('opportunities', ['id' => $opportunity->id]);
});

test('pending and approved listings cannot be deleted', function () {
    $pending = Opportunity::factory()->create();
    $approved = Opportunity::factory()->approved()->create();

    $this->actingAs(admin())->delete(route('admin.opportunities.destroy', $pending))->assertRedirect();
    $this->actingAs(admin())->delete(route('admin.opportunities.destroy', $approved))->assertRedirect();

    $this->assertDatabaseHas('opportunities', ['id' => $pending->id]);
    $this->assertDatabaseHas('opportunities', ['id' => $approved->id]);
});
