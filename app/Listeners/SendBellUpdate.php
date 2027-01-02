<?php

namespace App\Listeners;

use App\Events\BellUpdated;
use Illuminate\Notifications\Events\NotificationSent;

// Laravel fires NotificationSent after every notification, once per channel (database, mail).
// It finds this listener by itself from the type of handle(), so there is nothing to register.
class SendBellUpdate
{
    public function handle(NotificationSent $event): void
    {
        // Only when the row is saved in the notifications table: that is what the bell shows
        if ($event->channel !== 'database') {
            return;
        }

        BellUpdated::dispatch(
            $event->notifiable->id,
            $event->response->data['title'],
            $event->notifiable->unreadNotifications()->count(),
        );
    }
}
