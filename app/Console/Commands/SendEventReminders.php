<?php

namespace App\Console\Commands;

use App\Models\Opportunity;
use App\Notifications\EventReminder;
use Illuminate\Console\Command;

// php artisan reminders:send
// The scheduler runs it every morning (routes/console.php). For the demo, run it by hand.
class SendEventReminders extends Command
{
    protected $signature = 'reminders:send';

    protected $description = 'Remind volunteers about calendar activities that start tomorrow';

    public function handle(): int
    {
        // Listing times are Malaysia time, but the app clock is UTC
        $tomorrow = now('Asia/Kuala_Lumpur')->addDay()->toDateString();
        $sent = 0;

        $opportunities = Opportunity::with('calendarUsers')
            ->where('status', 'approved')
            ->whereDate('start_at', $tomorrow)
            ->get();

        foreach ($opportunities as $opportunity) {
            foreach ($opportunity->calendarUsers as $user) {
                // Running the command twice must not send the reminder twice.
                // start_at is checked too: a listing moved to a new date gets a new reminder.
                $alreadySent = $user->notifications()
                    ->where('type', EventReminder::class)
                    ->where('data->opportunity_id', $opportunity->id)
                    ->where('data->start_at', $opportunity->start_at->toDateTimeString())
                    ->exists();

                if (! $alreadySent) {
                    $user->notify(new EventReminder($opportunity));
                    $sent++;
                }
            }
        }

        $this->info("Reminders sent for {$tomorrow}: {$sent}");

        return self::SUCCESS;
    }
}
