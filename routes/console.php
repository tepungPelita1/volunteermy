<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Every Monday, before the week starts: read new listings from the active sources (saved as pending for the admin)
Schedule::command('scrape:run')->weeklyOn(1, '02:00')->timezone('Asia/Kuala_Lumpur')->withoutOverlapping();

// Every morning: remind volunteers about tomorrow's activities (bell + email)
Schedule::command('reminders:send')->dailyAt('08:00')->timezone('Asia/Kuala_Lumpur');
