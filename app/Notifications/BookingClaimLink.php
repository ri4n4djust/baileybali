<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class BookingClaimLink extends Notification
{
    public function __construct(public string $url) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Confirm booking access')
            ->line('Someone requested to add a booking associated with this email to their account.')
            ->action('Review request', $this->url)
            ->line('The link expires in 30 minutes. Ignore it if you did not request this.');
    }
}
