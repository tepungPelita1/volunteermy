<?php

use App\Models\Opportunity;
use App\Models\Source;
use App\Models\User;

function sourceAdmin(): User
{
    return User::factory()->create(['role' => 'admin']);
}

test('admin can add a source with just a name and a link', function () {
    $this->actingAs(sourceAdmin())
        ->post(route('admin.sources.store'), [
            'name' => 'Demo board',
            'base_url' => 'https://demo.test/events',
            'active' => '1',
        ])
        ->assertRedirect(route('admin.sources.index'));

    $this->assertDatabaseHas('sources', ['name' => 'Demo board', 'base_url' => 'https://demo.test/events', 'active' => true]);
});

test('admin can edit a source', function () {
    $source = Source::factory()->create();

    $this->actingAs(sourceAdmin())
        ->put(route('admin.sources.update', $source), [
            'name' => 'Renamed',
            'base_url' => 'https://new.test/list',
            'active' => '0',
        ])
        ->assertRedirect(route('admin.sources.index'));

    expect($source->fresh())
        ->name->toBe('Renamed')
        ->base_url->toBe('https://new.test/list')
        ->active->toBeFalse();
});

test('bad source input is rejected', function () {
    $this->actingAs(sourceAdmin())
        ->post(route('admin.sources.store'), ['name' => '', 'base_url' => 'not a url'])
        ->assertSessionHasErrors(['name', 'base_url']);
});

test('add and edit forms render', function () {
    $source = Source::factory()->create(['name' => 'Deedmob Malaysia']);

    $this->actingAs(sourceAdmin())->get(route('admin.sources.create'))
        ->assertOk()->assertSee('Add source');
    $this->actingAs(sourceAdmin())->get(route('admin.sources.edit', $source))
        ->assertOk()->assertSee('Edit source')->assertSee('Deedmob Malaysia');
});

test('admin can turn a source off and on', function () {
    $source = Source::factory()->create(['active' => true]);

    $this->actingAs(sourceAdmin())->patch(route('admin.sources.toggle', $source));
    expect($source->fresh()->active)->toBeFalse();

    $this->actingAs(sourceAdmin())->patch(route('admin.sources.toggle', $source));
    expect($source->fresh()->active)->toBeTrue();
});

test('deleting a source also deletes its listings', function () {
    $source = Source::factory()->create();
    Opportunity::factory()->count(2)->for($source)->create();

    $this->actingAs(sourceAdmin())
        ->delete(route('admin.sources.destroy', $source))
        ->assertRedirect(route('admin.sources.index'));

    $this->assertDatabaseMissing('sources', ['id' => $source->id]);
    expect(Opportunity::count())->toBe(0); // cascadeOnDelete
});

test('volunteer cannot manage sources', function () {
    $source = Source::factory()->create();
    $volunteer = User::factory()->create();

    $this->actingAs($volunteer)->get(route('admin.sources.create'))->assertForbidden();
    $this->actingAs($volunteer)->delete(route('admin.sources.destroy', $source))->assertForbidden();
    $this->assertDatabaseHas('sources', ['id' => $source->id]);
});
