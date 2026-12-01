<?php

namespace App\Notifications;

use App\Services\BookingAlertMessage;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class BookingReceived extends Notification
{
    public function __construct(public string $type, public string $number) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $message = (new MailMessage)->subject('New booking: '.$this->number);

        foreach (app(BookingAlertMessage::class)->lines($this->type, $this->number) as $line) {
            $message->line($line);
        }

        return $message->line('View the booking details in the admin panel.');
    }
}
