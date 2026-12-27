<?php

namespace App\Notifications;

use App\Models\Opportunity;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

// Sent to an organisation when the admin approves or rejects its listing.
class ListingReviewed extends Notification
{
    public function __construct(public Opportunity $opportunity) {}

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => $this->title(),
            'body' => $this->approved()
                ? 'Volunteers can see it now.'
                : "Reason: {$this->opportunity->rejection_reason}",
            'url' => $this->url(absolute: false),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)->subject($this->title())->greeting("Hi {$notifiable->name},");

        return $this->approved()
            ? $mail->line("Your listing \"{$this->opportunity->title}\" is approved. Volunteers can see it now.")
                ->action('View listing', $this->url())
            : $mail->line("Your listing \"{$this->opportunity->title}\" was not approved.")
                ->line("Reason: {$this->opportunity->rejection_reason}")
                ->action('Fix and resend', $this->url());
    }

    private function approved(): bool
    {
        return $this->opportunity->status === 'approved';
    }

    private function title(): string
    {
        return ($this->approved() ? 'Approved: ' : 'Not approved: ').$this->opportunity->title;
    }

    private function url(bool $absolute = true): string
    {
        return route($this->approved() ? 'opportunities.show' : 'org.opportunities.edit', $this->opportunity, $absolute);
    }
}
