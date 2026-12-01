<?php

namespace App\Jobs;

use App\Notifications\BookingReceived;
use App\Services\BookingAlertMessage;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use RuntimeException;

class SendBookingAlert implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(
        public string $type,
        public string $number,
        public string $channel,
        public int $recipient,
    ) {}

    public function handle(): void
    {
        if ($this->channel === 'mail') {
            $email = config('services.booking_alerts.emails.'.$this->recipient);
            $mailer = config('mail.default');
            $transport = config('mail.mailers.'.$mailer.'.transport');

            if (! is_string($email) || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new RuntimeException('Booking alert email recipient '.$this->recipient.' is not configured correctly.');
            }

            if (in_array($transport, ['log', 'array'], true)) {
                throw new RuntimeException('Booking alert email requires a real mail transport.');
            }

            Notification::route('mail', $email)->notify(new BookingReceived($this->type, $this->number));

            return;
        }

        if ($this->channel !== 'telegram') {
            throw new RuntimeException('Unsupported booking alert channel.');
        }

        $token = config('services.booking_alerts.telegram_bot_token');
        $chatId = config('services.booking_alerts.telegram_chat_ids.'.$this->recipient);

        if (! is_string($token) || ! preg_match('/^\d+:[A-Za-z0-9_-]+$/D', $token)) {
            throw new RuntimeException('Booking alert Telegram bot token is not configured correctly.');
        }

        if (! is_string($chatId) || ! preg_match('/^-?[1-9]\d*$/D', $chatId)) {
            throw new RuntimeException('Booking alert Telegram chat ID '.$this->recipient.' is not configured correctly.');
        }

        $message = implode("\n", app(BookingAlertMessage::class)->lines($this->type, $this->number));

        while ($message !== '') {
            $part = mb_strcut($message, 0, 4000, 'UTF-8');
            $message = substr($message, strlen($part));

            try {
                $response = Http::asForm()
                    ->connectTimeout(3)
                    ->timeout(10)
                    ->post('https://api.telegram.org/bot'.$token.'/sendMessage', [
                        'chat_id' => $chatId,
                        'text' => $part,
                    ]);
            } catch (ConnectionException) {
                throw new RuntimeException('Booking alert Telegram connection failed.');
            }

            if (! $response->successful() || $response->json('ok') !== true) {
                throw new RuntimeException('Booking alert Telegram delivery failed (HTTP '.$response->status().').');
            }
        }
    }
}
