<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class CustomerPasswordReset extends Notification
{
    public function __construct(public string $token) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Reset your password')
            ->line('You requested a password reset for your account.')
            ->action('Reset password', rtrim(config('app.url'), '/').route('customer.password.reset', ['token' => $this->token, 'email' => $notifiable->getEmailForPasswordReset()], false))
            ->line('This link expires in 60 minutes.');
    }
}
