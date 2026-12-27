<?php

use App\Events\BellUpdated;
use App\Models\User;
use App\Notifications\EventReminder;
use App\Models\Opportunity;
use Illuminate\Support\Facades\Event;

function useReverb(): void
{
    config([
        'broadcasting.default' => 'reverb',
        'broadcasting.connections.reverb.key' => 'test-key',
        'broadcasting.connections.reverb.secret' => 'test-secret',
        'broadcasting.connections.reverb.app_id' => 'test-app',
        'broadcasting.connections.reverb.options.port' => 1,  // nothing listens here
        'broadcasting.connections.reverb.options.host' => '127.0.0.1',
    ]);
    require base_path('routes/channels.php'); // channels belong to the broadcaster in use
}

test('a new notification sends one bell update to its owner', function () {
    Event::fake([BellUpdated::class]);
    $user = User::factory()->create(['role' => 'volunteer']);

    $user->notify(new EventReminder(Opportunity::factory()->approved()->create(['title' => 'Lake Cleanup'])));

    // Two channels (database and mail), but only one update
    Event::assertDispatchedTimes(BellUpdated::class, 1);
    Event::assertDispatched(BellUpdated::class, fn ($event) => $event->title === 'Tomorrow: Lake Cleanup'
        && $event->unread === 1
        && $event->broadcastOn()->name === "private-App.Models.User.{$user->id}");
});

test('users can only listen to their own channel', function () {
    useReverb();
    $me = User::factory()->create(['role' => 'volunteer']);
    $other = User::factory()->create(['role' => 'volunteer']);
    $ask = fn ($user) => $this->postJson('/broadcasting/auth', ['socket_id' => '1.1', 'channel_name' => "private-App.Models.User.{$user->id}"]);

    $ask($me)->assertForbidden();                         // guest
    $this->actingAs($me);
    $ask($me)->assertOk()->assertJsonStructure(['auth']);
    $ask($other)->assertForbidden();
});

test('a notification is still saved when Reverb is off', function () {
    useReverb();
    $user = User::factory()->create(['role' => 'volunteer']);

    $user->notify(new EventReminder(Opportunity::factory()->approved()->create()));

    expect($user->notifications()->count())->toBe(1);
});

test('the page gets the WebSocket settings only when Reverb is on, and never the secret', function () {
    $user = User::factory()->create(['role' => 'volunteer']);
    $this->actingAs($user)->get('/notifications')->assertOk()->assertDontSee('name="bell"', false);

    useReverb();
    $this->get('/notifications')->assertSee('name="bell"', false)->assertSee('test-key')->assertDontSee('test-secret');
    $this->actingAs(User::factory()->create(['role' => 'admin']))->get('/admin')->assertDontSee('name="bell"', false);
});

test('the dropdown list shows only my notifications', function () {
    $this->get('/notifications/latest')->assertRedirect('/login');

    [$me, $other] = User::factory()->count(2)->create(['role' => 'volunteer']);
    $me->notify(new EventReminder(Opportunity::factory()->approved()->create(['title' => 'Lake Cleanup'])));
    $other->notify(new EventReminder(Opportunity::factory()->approved()->create(['title' => 'Beach Walk'])));

    $this->actingAs($me)->get('/notifications/latest')->assertOk()
        ->assertSee('Lake Cleanup')->assertDontSee('Beach Walk')->assertDontSee('<html', false);
});
