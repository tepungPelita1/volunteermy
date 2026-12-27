<?php

use App\Models\Opportunity;
use App\Models\User;
use App\Notifications\EventReminder;
use App\Notifications\ListingReviewed;
use Illuminate\Support\Facades\Notification;

function volunteerWithActivity(array $listing = []): array
{
    $user = User::factory()->create(['role' => 'volunteer']);
    $opportunity = Opportunity::factory()->approved()->create(array_merge([
        'title' => 'Lake Cleanup',
        'start_at' => now('Asia/Kuala_Lumpur')->addDay()->format('Y-m-d').' 09:00:00',
    ], $listing));
    $user->calendarOpportunities()->attach($opportunity);

    return [$user, $opportunity];
}

function organisationListing(): Opportunity
{
    $organisation = User::factory()->create(['role' => 'organisation'])->organisation()->create([
        'name' => 'Yayasan Contoh', 'registration_type' => 'ros', 'registration_no' => 'PPM-1',
        'certificate_path' => 'certificates/x.pdf', 'phone' => '03-1', 'status' => 'approved',
    ]);

    return Opportunity::factory()->create(['title' => 'Lake Cleanup', 'source_id' => null, 'organisation_id' => $organisation->id, 'hash' => 'x']);
}

test('volunteers are reminded by bell and email about tomorrow only', function () {
    Notification::fake();
    [$tomorrow] = volunteerWithActivity();
    [$later] = volunteerWithActivity(['start_at' => now('Asia/Kuala_Lumpur')->addDays(2)]);
    [$rejected] = volunteerWithActivity(['status' => 'rejected']);

    $this->artisan('reminders:send')->assertSuccessful();

    Notification::assertSentTo($tomorrow, EventReminder::class, fn ($n, $channels) => $channels === ['database', 'mail']);
    Notification::assertNotSentTo([$later, $rejected], EventReminder::class);
});

test('"tomorrow" follows Malaysia time, not UTC', function () {
    // 8 Jan 23:00 UTC is already 9 Jan 07:00 in Malaysia
    $this->travelTo(\Illuminate\Support\Carbon::parse('2027-01-08 23:00:00', 'UTC'));
    [$user] = volunteerWithActivity(['start_at' => '2027-01-10 09:00:00']);

    $this->artisan('reminders:send');

    expect($user->notifications()->count())->toBe(1);
});

test('running the command twice sends one reminder, a new date sends another', function () {
    [$user, $opportunity] = volunteerWithActivity();

    $this->artisan('reminders:send');
    $this->artisan('reminders:send');
    expect($user->notifications()->count())->toBe(1);

    $opportunity->update(['start_at' => $opportunity->start_at->addHours(3)]);
    $this->artisan('reminders:send');
    expect($user->notifications()->count())->toBe(2);
});

test('the reminder runs every morning at 8, Malaysia time', function () {
    $event = collect(app(\Illuminate\Console\Scheduling\Schedule::class)->events())
        ->first(fn ($event) => str_contains($event->command, 'reminders:send'));

    expect($event->expression)->toBe('0 8 * * *')->and($event->timezone)->toBe('Asia/Kuala_Lumpur');
});

test('the bell shows the count, and opening a notification marks it as read', function () {
    [$user, $opportunity] = volunteerWithActivity();
    $this->artisan('reminders:send');

    $this->actingAs($user)->get('/notifications')->assertOk()
        ->assertSee('Notifications, 1 new')->assertSee('Tomorrow: Lake Cleanup');

    $this->patch(route('notifications.read', $user->notifications()->sole()->id))
        ->assertRedirect(route('opportunities.show', $opportunity));
    expect($user->unreadNotifications()->count())->toBe(0);
});

test('mark all as read only touches my own notifications', function () {
    [$me] = volunteerWithActivity();
    [$other] = volunteerWithActivity();
    $this->artisan('reminders:send');

    $this->actingAs($me)->patch(route('notifications.read', $other->notifications()->sole()->id))->assertNotFound();
    $this->patch(route('notifications.read-all'))->assertRedirect();

    expect($me->unreadNotifications()->count())->toBe(0)
        ->and($other->unreadNotifications()->count())->toBe(1);
});

test('an organisation is told when its listing is approved or rejected', function () {
    $opportunity = organisationListing();
    $owner = $opportunity->organisation->user;
    $admin = User::factory()->create(['role' => 'admin']);
    $url = route('admin.opportunities.status', $opportunity);

    $this->actingAs($admin)->patch($url, ['status' => 'rejected', 'rejection_reason' => 'Say what to bring']);
    $data = $owner->notifications()->sole()->data;
    expect($data['title'])->toBe('Not approved: Lake Cleanup')
        ->and($data['body'])->toContain('Say what to bring')
        ->and($data['url'])->toBe("/org/opportunities/{$opportunity->id}/edit");

    $this->actingAs($admin)->patch($url, ['status' => 'approved']);
    $this->actingAs($admin)->patch($url, ['status' => 'approved']);     // same decision again: no new notification
    expect($owner->notifications()->count())->toBe(2);

    $this->actingAs($owner)->get('/org')->assertSee('Notifications, 2 new')->assertSee('Approved: Lake Cleanup');
});

test('scraped listings notify nobody', function () {
    Notification::fake();
    $this->actingAs(User::factory()->create(['role' => 'admin']))
        ->patch(route('admin.opportunities.status', Opportunity::factory()->create()), ['status' => 'approved']);

    Notification::assertNothingSent();
});

test('the emails say what happened and link to the right page', function () {
    [$user, $opportunity] = volunteerWithActivity();
    $mail = (new EventReminder($opportunity))->toMail($user);
    expect($mail->subject)->toBe('Tomorrow: Lake Cleanup')
        ->and($mail->actionUrl)->toBe(route('opportunities.show', $opportunity))
        ->and((string) $mail->render())->toContain($opportunity->location_text);

    $listing = organisationListing();
    $listing->update(['status' => 'rejected', 'rejection_reason' => 'Say what to bring']);
    $mail = (new ListingReviewed($listing))->toMail($listing->organisation->user);
    expect($mail->actionText)->toBe('Fix and resend')->and((string) $mail->render())->toContain('Say what to bring');
});

test('deleting an account deletes its notifications', function () {
    [$user] = volunteerWithActivity();
    $this->artisan('reminders:send');
    $user->delete();
    $this->assertDatabaseCount('notifications', 0);
});

test('guests have no notifications page and admins have no bell', function () {
    $this->get('/notifications')->assertRedirect('/login');
    $this->actingAs(User::factory()->create(['role' => 'admin']))->get('/admin')->assertDontSee('aria-label="Notifications', false);
});
