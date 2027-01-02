<?php

namespace App\Notifications;

use App\Models\Opportunity;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

// Sent to a volunteer one day before an activity in their calendar (see SendEventReminders).
class EventReminder extends Notification
{
    public function __construct(public Opportunity $opportunity) {}

    // One notification, two channels: the bell (notifications table) and email
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    // Saved as JSON in notifications.data. title, body and url are what the bell shows.
    public function toArray(object $notifiable): array
    {
        return [
            'title' => "Tomorrow: {$this->opportunity->title}",
            'body' => $this->when().' · '.$this->opportunity->location_text,
            'url' => route('opportunities.show', $this->opportunity, absolute: false),
            // Used to avoid sending the same reminder twice
            'opportunity_id' => $this->opportunity->id,
            'start_at' => $this->opportunity->start_at->toDateTimeString(),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Tomorrow: {$this->opportunity->title}")
            ->greeting("Hi {$notifiable->name},")
            ->line("\"{$this->opportunity->title}\" by {$this->opportunity->organiser} is tomorrow.")
            ->line('When: '.$this->when())
            ->line("Where: {$this->opportunity->location_text}")
            ->action('View details', route('opportunities.show', $this->opportunity))
            ->line('You get this email because the activity is in your VolunteerMY calendar.');
    }

    private function when(): string
    {
        return $this->opportunity->start_at->format('D, j M Y, g:i A');
    }
}
