<?php

namespace App\Services;

use App\Jobs\SendBookingAlert;
use RuntimeException;

class BookingAlertDispatcher
{
    public function dispatch(string $type, string $number): void
    {
        if (! config('services.booking_alerts.enabled')) {
            return;
        }

        $queueDatabase = config('queue.connections.database.connection') ?? config('database.default');

        if (config('queue.connections.database.driver') !== 'database'
            || $queueDatabase !== config('database.default')) {
            throw new RuntimeException('Booking alerts require the database queue to use the booking database connection.');
        }

        foreach (['mail', 'telegram'] as $channel) {
            foreach ([1, 2] as $recipient) {
                SendBookingAlert::dispatch($type, $number, $channel, $recipient)
                    ->onConnection('database')
                    ->beforeCommit();
            }
        }
    }
}
