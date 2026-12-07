<?php

namespace App\Console\Commands;

use App\Services\CustomerAccountProvisioner;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class BackfillBookingCustomers extends Command
{
    protected $signature = 'bookings:provision-customers';

    protected $description = 'Create passwordless customer accounts for existing bookings with valid email addresses';

    public function handle(CustomerAccountProvisioner $provisioner): int
    {
        $created = 0;
        $existing = 0;
        $missing = 0;
        $invalid = 0;

        foreach (['orders', 'airport_transfer_bookings'] as $table) {
            DB::table($table)->select(['id', 'customer_name', 'customer_email', 'customer_phone'])
                ->orderBy('id')
                ->chunkById(500, function ($bookings) use ($provisioner, &$created, &$existing, &$missing, &$invalid): void {
                    foreach ($bookings as $booking) {
                        $email = trim((string) $booking->customer_email);
                        if ($email === '') {
                            $missing++;

                            continue;
                        }
                        if (Validator::make(['email' => $email], ['email' => ['required', 'email', 'max:255']])->fails()) {
                            $invalid++;

                            continue;
                        }
                        $customer = $provisioner->provision($booking->customer_name, $email, $booking->customer_phone);
                        if ($customer->wasRecentlyCreated) {
                            $created++;
                        } else {
                            $existing++;
                        }
                    }
                });
        }

        $this->info("Created: {$created}; existing: {$existing}; without email: {$missing}; invalid email: {$invalid}.");
        if ($invalid > 0) {
            $this->warn('Some bookings have invalid email addresses and require manual review.');

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
