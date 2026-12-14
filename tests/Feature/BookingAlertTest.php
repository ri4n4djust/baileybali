<?php

use App\Jobs\SendBookingAlert;
use App\Models\AirportTransfer;
use App\Models\AirportTransferBooking;
use App\Models\Daytrip;
use App\Models\Order;
use App\Models\Region;
use App\Notifications\BookingReceived;
use App\Services\BookingAlertDispatcher;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

function queuedBookingAlerts(): array
{
    return DB::table('jobs')->orderBy('id')->get()->map(
        fn ($row) => unserialize(json_decode($row->payload, true)['data']['command'])
    )->all();
}

function createTransferForAlert(): AirportTransferBooking
{
    return AirportTransferBooking::query()->create([
        'booking_number' => 'TR-123',
        'transfer_name' => 'Airport pickup',
        'transfer_type' => AirportTransfer::TYPE_AIRPORT_PICKUP,
        'origin' => 'Airport',
        'destination' => 'Ubud',
        'vehicle_type' => 'Car',
        'service_date' => '2026-12-05',
        'service_time' => '10:30',
        'journey_type' => 'return',
        'return_date' => '2026-12-06',
        'return_time' => '14:45',
        'passengers' => 3,
        'unit_price' => 25,
        'flight_number' => 'GA410',
        'customer_name' => 'Test Guest',
        'customer_phone' => '12345678',
        'customer_note' => 'Two bags',
    ]);
}

test('new orders enqueue one alert per recipient in the booking transaction', function () {
    config(['services.booking_alerts.enabled' => true]);
    $daytrip = Daytrip::query()->create([
        'title' => 'Daytrip',
        'slug' => 'daytrip',
        'price' => 10,
        'is_active' => true,
    ]);

    $this->post(route('orders.store', ['type' => 'daytrip', 'slug' => $daytrip->slug]), [
        'customer_name' => 'Guest',
        'customer_email' => 'guest@example.com',
        'customer_phone' => '+628123456789',
        'service_date' => now()->addDay()->toDateString(),
        'participants' => 2,
        'payment_option' => 'deposit',
    ])->assertRedirect(route('orders.confirmation'));

    $order = Order::query()->firstOrFail();
    $alerts = queuedBookingAlerts();
    expect($alerts)->toHaveCount(4);
    foreach ($alerts as $alert) {
        expect($alert)->toBeInstanceOf(SendBookingAlert::class)
            ->and($alert->type)->toBe('Order (daytrip)')
            ->and($alert->number)->toBe($order->order_number);
    }
    expect(array_map(fn ($alert) => [$alert->channel, $alert->recipient], $alerts))
        ->toBe([['mail', 1], ['mail', 2], ['telegram', 1], ['telegram', 2]]);
});

test('new transfer bookings enqueue one alert per recipient', function () {
    config(['services.booking_alerts.enabled' => true, 'services.google_maps.api_key' => 'test-key']);
    $region = Region::factory()->create(['name' => 'Ubud']);
    Http::preventStrayRequests();
    Http::fake([
        'places.googleapis.com/v1/places/place-123' => Http::response([
            'displayName' => ['text' => 'Ubud Hotel'],
            'addressComponents' => [
                ['longText' => 'Ubud', 'types' => ['administrative_area_level_3']],
                ['longText' => 'Bali', 'types' => ['administrative_area_level_1']],
                ['shortText' => 'ID', 'types' => ['country']],
            ],
            'location' => ['latitude' => -8.5069, 'longitude' => 115.2625],
        ]),
    ]);
    $transfer = AirportTransfer::query()->create([
        'title' => 'Airport Pickup',
        'slug' => 'airport-pickup-alert',
        'transfer_type' => AirportTransfer::TYPE_AIRPORT_PICKUP,
        'origin' => 'Airport',
        'destination_area' => 'Ubud',
        'destination_region_id' => $region->id,
        'destination_place_id' => 'place-123',
        'vehicle_type' => 'Car',
        'max_passengers' => 4,
        'max_luggage' => 2,
        'one_way_price' => 20,
        'return_price' => 30,
        'is_active' => true,
    ]);

    $this->post(route('transfer-bookings.store'), [
        'transfer_type' => AirportTransfer::TYPE_AIRPORT_PICKUP,
        'airport_transfer_id' => $transfer->id,
        'destination_place_id' => 'place-123',
        'customer_name' => 'Guest',
        'customer_email' => 'guest@example.com',
        'customer_phone' => '+628123456789',
        'service_date' => now()->addDay()->toDateString(),
        'service_time' => '10:30',
        'journey_type' => 'one_way',
        'passengers' => 2,
    ])->assertRedirect(route('transfer-booking.confirmation'));

    $booking = AirportTransferBooking::query()->firstOrFail();
    $alerts = queuedBookingAlerts();
    expect($alerts)->toHaveCount(4);
    foreach ($alerts as $alert) {
        expect($alert->type)->toBe('Transfer')
            ->and($alert->number)->toBe($booking->booking_number);
    }
    expect(array_map(fn ($alert) => [$alert->channel, $alert->recipient], $alerts))
        ->toBe([['mail', 1], ['mail', 2], ['telegram', 1], ['telegram', 2]]);
    Http::assertSentCount(1);
});

test('invalid booking requests do not create alerts', function () {
    config(['services.booking_alerts.enabled' => true]);
    $daytrip = Daytrip::query()->create([
        'title' => 'Daytrip',
        'slug' => 'daytrip-invalid-alert',
        'price' => 10,
        'is_active' => true,
    ]);

    $this->post(route('orders.store', ['type' => 'daytrip', 'slug' => $daytrip->slug]), [])
        ->assertSessionHasErrors(['customer_name', 'customer_phone']);
    $this->post(route('transfer-bookings.store'), [])
        ->assertSessionHasErrors('transfer_type');

    $this->assertDatabaseCount('orders', 0);
    $this->assertDatabaseCount('airport_transfer_bookings', 0);
    $this->assertDatabaseCount('jobs', 0);
});

test('booking alerts are rolled back with the transaction', function () {
    config(['services.booking_alerts.enabled' => true]);

    try {
        DB::transaction(function () {
            app(BookingAlertDispatcher::class)->dispatch('Transfer', 'TR-123');
            throw new RuntimeException('Roll back');
        });
    } catch (RuntimeException $exception) {
        expect($exception->getMessage())->toBe('Roll back');
    }

    $this->assertDatabaseCount('jobs', 0);
});

test('disabled booking alerts do not enqueue jobs', function () {
    config(['services.booking_alerts.enabled' => false]);

    app(BookingAlertDispatcher::class)->dispatch('Transfer', 'TR-123');

    $this->assertDatabaseCount('jobs', 0);
});

test('booking is rolled back when the alert queue uses another database connection', function () {
    config([
        'services.booking_alerts.enabled' => true,
        'queue.connections.database.connection' => 'different-connection',
    ]);
    $daytrip = Daytrip::query()->create([
        'title' => 'Daytrip',
        'slug' => 'daytrip-queue-error',
        'price' => 10,
        'is_active' => true,
    ]);

    $this->post(route('orders.store', ['type' => 'daytrip', 'slug' => $daytrip->slug]), [
        'customer_name' => 'Guest',
        'customer_email' => 'guest@example.com',
        'customer_phone' => '+628123456789',
        'service_date' => now()->addDay()->toDateString(),
        'participants' => 1,
        'payment_option' => 'deposit',
    ])->assertInternalServerError();

    $this->assertDatabaseCount('orders', 0);
    $this->assertDatabaseCount('jobs', 0);
});

test('email alerts send order and customer details to the configured recipient', function (int $recipient, string $address) {
    Notification::fake();
    config([
        'services.booking_alerts.emails.'.$recipient => $address,
        'mail.default' => 'smtp',
    ]);
    Order::factory()->create([
        'order_number' => 'BT-123',
        'product_type' => 'daytrip',
        'product_name' => 'Ubud Daytrip',
        'service_date' => '2026-12-05',
        'participants' => 2,
        'total_amount' => 50,
        'deposit_amount' => 15,
        'payment_option' => 'deposit',
        'order_status' => 'pending',
        'payment_status' => 'unpaid',
        'customer_name' => 'Test Guest',
        'customer_email' => 'guest@example.com',
        'customer_phone' => '12345678',
        'customer_note' => 'Vegetarian',
    ]);

    (new SendBookingAlert('Order (daytrip)', 'BT-123', 'mail', $recipient))->handle();

    Notification::assertSentOnDemand(BookingReceived::class, function (BookingReceived $notification, array $channels, AnonymousNotifiable $notifiable) use ($address) {
        $message = $notification->toMail($notifiable);

        return $notifiable->routes['mail'] === $address
            && $channels === ['mail']
            && $message->subject === 'New booking: BT-123'
            && $message->introLines === [
                'New order',
                'Reference: BT-123',
                'Type: Day Trip',
                'Product: Ubud Daytrip',
                'Date: 05 Dec 2026',
                'Travelers: 2',
                'Total: USD 50.00',
                'Payment option: 30% deposit',
                'Deposit: USD 15.00',
                'Booking status: Awaiting confirmation',
                'Payment status: Unpaid',
                'Customer: Test Guest',
                'Email: guest@example.com',
                'Phone: 12345678',
                'Note: Vegetarian',
                'View the booking details in the admin panel.',
            ];
    });
})->with([[1, 'first@example.com'], [2, 'second@example.com']]);

test('transfer email renders booking and customer details in html and plain text', function () {
    config(['mail.default' => 'array']);
    createTransferForAlert();

    Notification::route('mail', 'first@example.com')->notify(new BookingReceived('Transfer', 'TR-123'));

    $email = Mail::mailer('array')->getSymfonyTransport()->messages()->last()->getOriginalMessage();
    expect($email->getSubject())->toBe('New booking: TR-123')
        ->and($email->getHtmlBody())->toContain('Airport pickup', 'Airport to Ubud', '06 Dec 2026 14:45', 'USD 25.00', 'Test Guest', '12345678', 'Two bags')
        ->and($email->getTextBody())->toContain('Airport pickup', 'Airport to Ubud', '06 Dec 2026 14:45', 'USD 25.00', 'Test Guest', '12345678', 'Two bags');
});

test('email does not send if the booking was removed', function () {
    config(['mail.default' => 'array']);

    expect(fn () => Notification::route('mail', 'first@example.com')->notify(new BookingReceived('Order (daytrip)', 'BT-missing')))
        ->toThrow(ModelNotFoundException::class);
    expect(Mail::mailer('array')->getSymfonyTransport()->messages())->toHaveCount(0);
});

test('telegram alerts send order and customer details to the configured chat', function () {
    Http::preventStrayRequests();
    Http::fake(['api.telegram.org/bot123:test-token/sendMessage' => Http::response(['ok' => true])]);
    config([
        'services.booking_alerts.telegram_bot_token' => '123:test-token',
        'services.booking_alerts.telegram_chat_ids.2' => '456',
    ]);
    Order::factory()->create([
        'order_number' => 'BT-123',
        'product_type' => 'daytrip',
        'product_name' => 'Ubud Daytrip',
        'service_date' => '2026-12-05',
        'participants' => 2,
        'total_amount' => 50,
        'deposit_amount' => 15,
        'payment_option' => 'deposit',
        'order_status' => 'pending',
        'payment_status' => 'unpaid',
        'customer_name' => 'Test Guest',
        'customer_email' => 'guest@example.com',
        'customer_phone' => '12345678',
        'customer_note' => 'Vegetarian',
    ]);

    (new SendBookingAlert('Order (daytrip)', 'BT-123', 'telegram', 2))->handle();

    Http::assertSent(fn ($request) => $request->url() === 'https://api.telegram.org/bot123:test-token/sendMessage'
        && $request['chat_id'] === '456'
        && $request['text'] === implode("\n", [
            'New order',
            'Reference: BT-123',
            'Type: Day Trip',
            'Product: Ubud Daytrip',
            'Date: 05 Dec 2026',
            'Travelers: 2',
            'Total: USD 50.00',
            'Payment option: 30% deposit',
            'Deposit: USD 15.00',
            'Booking status: Awaiting confirmation',
            'Payment status: Unpaid',
            'Customer: Test Guest',
            'Email: guest@example.com',
            'Phone: 12345678',
            'Note: Vegetarian',
        ]));
    Http::assertSentCount(1);
});

test('telegram alerts send transfer route and return details', function () {
    Http::preventStrayRequests();
    Http::fake(['api.telegram.org/bot123:test-token/sendMessage' => Http::response(['ok' => true])]);
    config([
        'services.booking_alerts.telegram_bot_token' => '123:test-token',
        'services.booking_alerts.telegram_chat_ids.1' => '456',
    ]);
    createTransferForAlert();

    (new SendBookingAlert('Transfer', 'TR-123', 'telegram', 1))->handle();

    Http::assertSent(fn ($request) => $request['chat_id'] === '456'
        && $request['text'] === implode("\n", [
            'New transfer booking',
            'Reference: TR-123',
            'Transfer: Airport pickup',
            'Route: Airport to Ubud',
            'Date: 05 Dec 2026 10:30',
            'Passengers: 3',
            'Journey: Return',
            'Return: 06 Dec 2026 14:45',
            'Price per vehicle: USD 25.00',
            'Flight: GA410',
            'Status: Awaiting confirmation',
            'Customer: Test Guest',
            'Email: -',
            'Phone: 12345678',
            'Note: Two bags',
        ]));
    Http::assertSentCount(1);
});

test('long unicode booking details are sent without truncation', function () {
    Http::preventStrayRequests();
    Http::fake(['api.telegram.org/bot123:test-token/sendMessage' => Http::response(['ok' => true])]);
    config([
        'services.booking_alerts.telegram_bot_token' => '123:test-token',
        'services.booking_alerts.telegram_chat_ids.1' => '456',
    ]);
    $note = str_repeat('🌴', 2000);
    Order::factory()->create(['order_number' => 'BT-123', 'customer_note' => $note]);

    (new SendBookingAlert('Order (daytrip)', 'BT-123', 'telegram', 1))->handle();

    $messages = Http::recorded()->map(fn ($pair) => $pair[0]['text'])->all();
    expect(count($messages))->toBeGreaterThan(1)
        ->and(implode('', $messages))->toContain('Note: '.$note);
    foreach ($messages as $message) {
        expect(strlen($message))->toBeLessThanOrEqual(4000)
            ->and(mb_check_encoding($message, 'UTF-8'))->toBeTrue();
    }
});

test('a telegram alert fails visibly if its booking was removed', function () {
    Http::preventStrayRequests();
    Http::fake(['api.telegram.org/bot123:test-token/sendMessage' => Http::response(['ok' => true])]);
    config([
        'services.booking_alerts.telegram_bot_token' => '123:test-token',
        'services.booking_alerts.telegram_chat_ids.1' => '456',
    ]);

    expect(fn () => (new SendBookingAlert('Order (daytrip)', 'BT-missing', 'telegram', 1))->handle())
        ->toThrow(ModelNotFoundException::class);
    Http::assertNothingSent();
});

test('telegram delivery failures never expose the bot token', function (string $failure) {
    Http::preventStrayRequests();
    Http::fake([
        'api.telegram.org/bot123:test-token/sendMessage' => match ($failure) {
            'connection' => Http::failedConnection('Secret URL: https://api.telegram.org/bot123:test-token/sendMessage'),
            'http' => Http::response(['ok' => false], 401),
            'api' => Http::response(['ok' => false], 200),
        },
    ]);
    config([
        'services.booking_alerts.telegram_bot_token' => '123:test-token',
        'services.booking_alerts.telegram_chat_ids.1' => '456',
    ]);
    Order::factory()->create(['order_number' => 'BT-123']);

    try {
        (new SendBookingAlert('Order (daytrip)', 'BT-123', 'telegram', 1))->handle();
        $this->fail('Delivery failure was not reported.');
    } catch (RuntimeException $exception) {
        expect((string) $exception)->not->toContain('123:test-token');
    }
    Http::assertSentCount(1);
})->with(['connection', 'http', 'api']);

test('one failed delivery does not prevent another recipient from receiving an alert', function () {
    Http::preventStrayRequests();
    Http::fake([
        'api.telegram.org/bot123:test-token/sendMessage' => fn ($request) => $request['chat_id'] === '111'
            ? Http::response(['ok' => false], 403)
            : Http::response(['ok' => true]),
    ]);
    config([
        'services.booking_alerts.telegram_bot_token' => '123:test-token',
        'services.booking_alerts.telegram_chat_ids.1' => '111',
        'services.booking_alerts.telegram_chat_ids.2' => '222',
    ]);
    Order::factory()->create(['order_number' => 'BT-123']);
    SendBookingAlert::dispatch('Order (daytrip)', 'BT-123', 'telegram', 1)->onConnection('database')->beforeCommit();
    SendBookingAlert::dispatch('Order (daytrip)', 'BT-123', 'telegram', 2)->onConnection('database')->beforeCommit();

    $this->artisan('queue:work', ['connection' => 'database', '--once' => true]);
    $this->artisan('queue:work', ['connection' => 'database', '--once' => true]);

    $this->assertDatabaseCount('jobs', 0);
    $this->assertDatabaseCount('failed_jobs', 1);
    expect(DB::table('failed_jobs')->value('exception'))->not->toContain('123:test-token');
    Http::assertSent(fn ($request) => $request['chat_id'] === '222');
    Http::assertSentCount(2);
});

test('missing recipient settings and non-delivery mail transports fail visibly', function (string $channel, array $settings) {
    config($settings);

    expect(fn () => (new SendBookingAlert('Transfer', 'TR-123', $channel, 1))->handle())
        ->toThrow(RuntimeException::class);
})->with([
    ['mail', ['services.booking_alerts.emails.1' => null, 'mail.default' => 'smtp']],
    ['mail', ['services.booking_alerts.emails.1' => 'first@example.com', 'mail.default' => 'log']],
    ['telegram', ['services.booking_alerts.telegram_bot_token' => null]],
    ['telegram', ['services.booking_alerts.telegram_bot_token' => '123:test-token', 'services.booking_alerts.telegram_chat_ids.1' => null]],
]);
