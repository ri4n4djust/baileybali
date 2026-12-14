<?php

use App\Models\AirportTransfer;
use App\Models\AirportTransferBooking;
use App\Models\Customer;
use App\Models\Daytrip;
use App\Models\Order;
use App\Models\Region;
use App\Notifications\BookingClaimLink;
use App\Notifications\CustomerPasswordReset;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\URL;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['mail.default' => 'smtp']);
});

test('customers register and log in separately from administrators', function () {
    $this->post(route('customer.register.store'), [
        'name' => 'Guest',
        'email' => 'guest@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ])->assertRedirect(route('customer.account'));

    $customer = Customer::firstOrFail();
    $this->assertAuthenticatedAs($customer, 'customer');
    $this->assertGuest('web');
    $this->get(route('customer.account'))->assertOk()->assertSee('Guest');
    $this->get('/admin')->assertRedirect(route('filament.admin.auth.login'));
    $this->post(route('customer.logout'))->assertRedirect(route('catalog.index'));
    $this->assertGuest('customer');
    $this->post(route('customer.login'), ['email' => $customer->email, 'password' => 'wrong'])
        ->assertSessionHasErrors('email');
    $this->post(route('customer.login'), ['email' => $customer->email, 'password' => 'password123'])
        ->assertRedirect(route('customer.account'));
    $this->assertAuthenticatedAs($customer, 'customer');
});

test('a guest cannot access customer account', function () {
    $this->get(route('customer.account'))->assertRedirect(route('login'));
});

test('login is the initial tab on the login page', function () {
    $this->get(route('login'))->assertOk()
        ->assertSee('data-initial-tab="login"', false)
        ->assertSee('Login with Google')
        ->assertSee('Track booking or transfer');
});

test('google login is available only when configured', function () {
    config(['services.google.client_id' => null, 'services.google.client_secret' => null, 'services.google.redirect' => null]);

    $this->get(route('login'))
        ->assertOk()
        ->assertSee('Login with Google')
        ->assertSee('Google login is currently unavailable.')
        ->assertDontSee('href="'.route('customer.google').'"', false);

    config(['services.google.client_id' => 'client', 'services.google.client_secret' => 'secret', 'services.google.redirect' => 'https://example.test/callback']);

    $this->get(route('login'))
        ->assertOk()
        ->assertSee('href="'.route('customer.google').'"', false)
        ->assertDontSee('Google login is currently unavailable.');
});

test('customer profile and password require a valid current password', function () {
    $customer = Customer::factory()->create(['password' => 'old-password']);
    $this->actingAs($customer, 'customer')
        ->patch(route('customer.account.update'), ['name' => 'Updated'])->assertRedirect();
    expect($customer->fresh()->name)->toBe('Updated');

    $this->put(route('customer.account.password'), [
        'current_password' => 'incorrect',
        'password' => 'new-password',
        'password_confirmation' => 'new-password',
    ])->assertSessionHasErrors('current_password');
    expect(Hash::check('old-password', $customer->fresh()->password))->toBeTrue();

    $this->put(route('customer.account.password'), [
        'current_password' => 'old-password',
        'password' => 'new-password',
        'password_confirmation' => 'new-password',
    ])->assertSessionHasNoErrors();
    expect(Hash::check('new-password', $customer->fresh()->password))->toBeTrue();
});

test('password reset is scoped to customer accounts', function () {
    Notification::fake();
    $customer = Customer::factory()->create();
    $this->post(route('customer.password.email'), ['email' => $customer->email])
        ->assertSessionHas('status');
    Notification::assertSentTo($customer, CustomerPasswordReset::class);
    $token = Password::broker('customers')->createToken($customer);
    $this->post(route('customer.password.update'), [
        'token' => $token,
        'email' => $customer->email,
        'password' => 'new-password',
        'password_confirmation' => 'new-password',
    ])->assertRedirect(route('login'));
    expect(Hash::check('new-password', $customer->fresh()->password))->toBeTrue();
});

test('password reset links unclaimed bookings matching the customer email', function () {
    $customer = Customer::factory()->create(['email' => 'guest@example.com', 'password' => null]);
    $otherCustomer = Customer::factory()->create();
    $order = Order::factory()->create([
        'customer_id' => null,
        'order_number' => 'BT-OLDER',
        'customer_email' => 'GUEST@example.com',
    ]);
    $transfer = AirportTransferBooking::create([
        'customer_id' => null,
        'booking_number' => 'TR-OLDER',
        'transfer_name' => 'Airport pickup',
        'transfer_type' => AirportTransfer::TYPE_AIRPORT_PICKUP,
        'origin' => 'Airport',
        'destination' => 'Ubud',
        'vehicle_type' => 'Car',
        'service_date' => now()->addDay()->toDateString(),
        'service_time' => '10:30',
        'passengers' => 2,
        'unit_price' => 25,
        'customer_name' => 'Guest',
        'customer_email' => 'Guest@Example.com',
        'customer_phone' => '12345678',
    ]);
    $ownedOrder = Order::factory()->create([
        'customer_id' => $otherCustomer->id,
        'customer_email' => $customer->email,
        'order_number' => 'BT-OWNED',
    ]);
    $unmatchedOrder = Order::factory()->create([
        'customer_id' => null,
        'customer_email' => 'different@example.com',
        'order_number' => 'BT-OTHER',
    ]);
    $token = Password::broker('customers')->createToken($customer);

    $this->post(route('customer.password.update'), [
        'token' => $token,
        'email' => $customer->email,
        'password' => 'new-password',
        'password_confirmation' => 'new-password',
    ])->assertRedirect(route('login'));

    expect($order->fresh()->customer_id)->toBe($customer->id)
        ->and($transfer->fresh()->customer_id)->toBe($customer->id)
        ->and($ownedOrder->fresh()->customer_id)->toBe($otherCustomer->id)
        ->and($unmatchedOrder->fresh()->customer_id)->toBeNull();

    $this->post(route('customer.login'), [
        'email' => $customer->email,
        'password' => 'new-password',
    ])->assertRedirect(route('customer.account'));
    $this->get(route('customer.account'))
        ->assertSee('BT-OLDER')
        ->assertSee('TR-OLDER')
        ->assertDontSee('BT-OWNED')
        ->assertDontSee('BT-OTHER');
});

test('invalid password reset tokens do not link bookings', function () {
    $customer = Customer::factory()->create(['password' => null]);
    $order = Order::factory()->create([
        'customer_id' => null,
        'customer_email' => $customer->email,
    ]);

    $this->post(route('customer.password.update'), [
        'token' => 'invalid-token',
        'email' => $customer->email,
        'password' => 'new-password',
        'password_confirmation' => 'new-password',
    ])->assertSessionHasErrors('email');

    expect($order->fresh()->customer_id)->toBeNull();
});

test('email-dependent account actions fail explicitly when mail is not configured', function () {
    config(['mail.default' => 'log']);
    $customer = Customer::factory()->create();
    $this->post(route('customer.password.email'), ['email' => $customer->email])->assertStatus(503);
    $this->actingAs($customer, 'customer')
        ->post(route('customer.claim.request'), ['number' => 'BT-123'])->assertStatus(503);
});

test('google login only creates accounts for verified identities and never links an existing email automatically', function () {
    config(['services.google.client_id' => 'client', 'services.google.client_secret' => 'secret', 'services.google.redirect' => 'https://example.test/callback']);
    $google = (new GoogleUser)->map(['id' => 'google-123', 'name' => 'Google Guest', 'email' => 'guest@example.com'])
        ->setRaw(['email_verified' => true]);
    Socialite::shouldReceive('driver->user')->once()->andReturn($google);
    $this->get(route('customer.google.callback'))->assertRedirect(route('customer.account'));
    $customer = Customer::where('google_id', 'google-123')->firstOrFail();
    $this->assertAuthenticatedAs($customer, 'customer');
    $this->assertGuest('web');
});

test('google login rejects an unverified email', function () {
    config(['services.google.client_id' => 'client', 'services.google.client_secret' => 'secret', 'services.google.redirect' => 'https://example.test/callback']);
    $google = (new GoogleUser)->map(['id' => 'google-123', 'email' => 'guest@example.com'])
        ->setRaw(['email_verified' => false]);
    Socialite::shouldReceive('driver->user')->once()->andReturn($google);
    $this->get(route('customer.google.callback'))->assertRedirect(route('login'))->assertSessionHasErrors('email');
    expect(Customer::count())->toBe(0);
});

test('google cannot take over an existing email account', function () {
    config(['services.google.client_id' => 'client', 'services.google.client_secret' => 'secret', 'services.google.redirect' => 'https://example.test/callback']);
    Customer::factory()->create(['email' => 'guest@example.com']);
    $google = (new GoogleUser)->map(['id' => 'google-123', 'email' => 'guest@example.com'])
        ->setRaw(['email_verified' => true]);
    Socialite::shouldReceive('driver->user')->once()->andReturn($google);
    $this->get(route('customer.google.callback'))->assertRedirect(route('login'))->assertSessionHasErrors('email');
    expect(Customer::whereNotNull('google_id')->count())->toBe(0);
});

test('orders created while signed in belong only to that customer', function () {
    $customer = Customer::factory()->create();
    $other = Customer::factory()->create();
    $daytrip = Daytrip::query()->create(['title' => 'Trip', 'slug' => 'trip', 'price' => 10, 'is_active' => true]);
    $this->actingAs($customer, 'customer')->post(route('orders.store', ['type' => 'daytrip', 'slug' => $daytrip->slug]), [
        'customer_name' => 'Guest', 'customer_email' => 'guest@example.com', 'customer_phone' => '+628123456789',
        'service_date' => now()->addDay()->toDateString(), 'participants' => 1, 'payment_option' => 'pay_later',
    ])->assertRedirect(route('orders.confirmation'));
    $order = Order::firstOrFail();
    expect($order->customer_id)->toBe($customer->id);
    $this->get(route('customer.account'))->assertSee($order->order_number);
    $this->actingAs($other, 'customer')->get(route('customer.account'))->assertDontSee($order->order_number);
});

test('transfer bookings created while signed in belong to the customer', function () {
    config(['services.google_maps.api_key' => 'test-key']);
    $region = Region::factory()->create(['name' => 'Ubud']);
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
    $customer = Customer::factory()->create();
    $transfer = AirportTransfer::create([
        'title' => 'Airport Pickup',
        'slug' => 'pickup-customer',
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
    $this->actingAs($customer, 'customer')->post(route('transfer-bookings.store'), [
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
    $booking = AirportTransferBooking::firstOrFail();
    expect($booking->customer_id)->toBe($customer->id);
    $this->get(route('customer.account'))->assertSee($booking->booking_number);
});

test('guests can track an order without exposing customer details or claiming it', function () {
    $order = Order::factory()->create([
        'customer_id' => null, 'order_number' => 'BT-TRACK', 'product_name' => 'Ubud Day Trip',
        'service_date' => '2027-01-15', 'order_status' => 'confirmed',
        'customer_name' => 'Private Customer', 'customer_email' => 'guest@example.com',
        'customer_phone' => '1234567890', 'customer_note' => 'Private note',
    ]);

    $response = $this->post(route('booking-tracking'), [
        'tracking_number' => 'BT-TRACK', 'tracking_email' => 'GUEST@example.com',
    ]);

    $response->assertOk()->assertSee('data-initial-tab="tracking"', false)
        ->assertSee('Ubud Day Trip')->assertSee('15 Jan 2027')->assertSee('Confirmed')
        ->assertDontSee('Private Customer')->assertDontSee('guest@example.com')
        ->assertDontSee('1234567890')->assertDontSee('Private note');
    expect($response->headers->get('Cache-Control'))->toContain('no-store')->toContain('private');
    expect($order->fresh()->customer_id)->toBeNull();
    $this->assertGuest('customer');
});

test('guests can track a transfer without exposing customer details', function () {
    $booking = AirportTransferBooking::create([
        'booking_number' => 'TR-TRACK', 'transfer_name' => 'Airport pickup',
        'transfer_type' => AirportTransfer::TYPE_AIRPORT_PICKUP,
        'origin' => 'Airport', 'destination' => 'Ubud', 'vehicle_type' => 'Car',
        'service_date' => '2027-02-20', 'service_time' => '10:30',
        'passengers' => 2, 'unit_price' => 25, 'status' => 'completed',
        'customer_name' => 'Private Transfer Guest', 'customer_email' => 'transfer@example.com',
        'customer_phone' => '9876543210', 'customer_note' => 'Private transfer note',
    ]);

    $this->post(route('booking-tracking'), [
        'tracking_number' => 'TR-TRACK', 'tracking_email' => 'transfer@example.com',
    ])->assertOk()->assertSee('Airport pickup')->assertSee('20 Feb 2027')->assertSee('Completed')
        ->assertDontSee('Private Transfer Guest')->assertDontSee('transfer@example.com')
        ->assertDontSee('9876543210')->assertDontSee('Private transfer note');

    $this->post(route('booking-tracking'), [
        'tracking_number' => 'TR-TRACK', 'tracking_email' => 'wrong@example.com',
    ])->assertOk()->assertSee('No booking found for that number and email.')->assertDontSee('Airport pickup');

    expect($booking->fresh()->customer_id)->toBeNull();
    $this->assertGuest('customer');
});

test('tracking escapes service names in its result', function () {
    Order::factory()->create([
        'order_number' => 'BT-HTML', 'product_name' => '<script>alert(1)</script>',
        'customer_email' => 'guest@example.com',
    ]);

    $this->post(route('booking-tracking'), [
        'tracking_number' => 'BT-HTML', 'tracking_email' => 'guest@example.com',
    ])->assertOk()->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
        ->assertDontSee('<script>alert(1)</script>', false);
});

test('tracking gives the same response for incorrect details and bookings without email', function () {
    Order::factory()->create([
        'order_number' => 'BT-TRACK', 'product_name' => 'Secret trip',
        'customer_email' => 'guest@example.com',
    ]);
    Order::factory()->create([
        'order_number' => 'BT-NO-EMAIL', 'product_name' => 'Old trip', 'customer_email' => null,
    ]);

    foreach ([
        ['BT-TRACK', 'wrong@example.com'],
        ['BT-WRONG', 'guest@example.com'],
        ['BT-NO-EMAIL', 'guest@example.com'],
    ] as [$number, $email]) {
        $this->post(route('booking-tracking'), ['tracking_number' => $number, 'tracking_email' => $email])
            ->assertOk()->assertSee('No booking found for that number and email.')
            ->assertDontSee('Secret trip')->assertDontSee('Old trip');
    }
});

test('tracking validation errors stay separate from login errors', function () {
    $this->from(route('login'))->post(route('booking-tracking'), [
        'tracking_email' => 'not-an-email',
    ])->assertRedirect(route('login'));

    $this->get(route('login'))->assertOk()
        ->assertSee('data-initial-tab="tracking"', false)
        ->assertSee('The tracking number field is required.')
        ->assertSee('The tracking email field must be a valid email address.');
});

test('tracking rate limit does not share the login limit', function () {
    for ($i = 0; $i < 5; $i++) {
        $this->post(route('booking-tracking'), [
            'tracking_number' => 'BT-NOT-FOUND', 'tracking_email' => 'guest@example.com',
        ])->assertOk();
    }

    $this->post(route('booking-tracking'), [
        'tracking_number' => 'BT-NOT-FOUND', 'tracking_email' => 'guest@example.com',
    ])->assertStatus(429);
    $this->post(route('customer.login'), ['email' => 'guest@example.com', 'password' => 'wrong'])
        ->assertRedirect()->assertSessionHasErrors('email');
});

test('old bookings require a signed email link and confirmation before linking', function () {
    Notification::fake();
    $customer = Customer::factory()->create();
    $other = Customer::factory()->create();
    $order = Order::factory()->create(['customer_id' => null, 'customer_email' => 'booking@example.com']);
    $this->actingAs($customer, 'customer')->post(route('customer.claim.request'), ['number' => $order->order_number])
        ->assertSessionHas('status');
    $url = null;
    Notification::assertSentOnDemand(BookingClaimLink::class, function ($notification, $channels, $notifiable) use (&$url) {
        $url = $notification->url;

        return $notifiable->routes['mail'] === 'booking@example.com';
    });
    expect($order->fresh()->customer_id)->toBeNull();
    $this->actingAs($other, 'customer')->get($url)->assertForbidden();
    $order->update(['customer_email' => 'changed@example.com']);
    $this->actingAs($customer, 'customer')->get($url)->assertStatus(410);
    $order->update(['customer_email' => 'booking@example.com']);
    $this->actingAs($customer, 'customer')->get($url)->assertOk();
    expect($order->fresh()->customer_id)->toBeNull();
    $this->post($url)->assertRedirect(route('customer.account'));
    expect($order->fresh()->customer_id)->toBe($customer->id);
    $this->post($url)->assertStatus(410);
});

test('invalid and expired claim links cannot attach a booking', function () {
    $customer = Customer::factory()->create();
    $order = Order::factory()->create(['customer_email' => 'booking@example.com']);
    $url = URL::temporarySignedRoute('customer.claim.show', now()->subMinute(), [
        'type' => 'order', 'id' => $order->id, 'customer' => $customer->id,
        'email_hash' => hash_hmac('sha256', $order->customer_email, config('app.key')),
    ], absolute: false);
    $this->actingAs($customer, 'customer')->get($url)->assertForbidden();
    expect($order->fresh()->customer_id)->toBeNull();
});

test('older transfer bookings can be claimed through the recorded email', function () {
    Notification::fake();
    $customer = Customer::factory()->create();
    $booking = AirportTransferBooking::create([
        'booking_number' => 'TR-OLD',
        'transfer_name' => 'Airport pickup',
        'transfer_type' => AirportTransfer::TYPE_AIRPORT_PICKUP,
        'origin' => 'Airport',
        'destination' => 'Ubud',
        'vehicle_type' => 'Car',
        'service_date' => now()->addDay()->toDateString(),
        'service_time' => '10:30',
        'passengers' => 2,
        'unit_price' => 25,
        'customer_name' => 'Guest',
        'customer_email' => 'guest@example.com',
        'customer_phone' => '12345678',
    ]);
    $this->actingAs($customer, 'customer')->post(route('customer.claim.request'), ['number' => $booking->booking_number]);
    $url = null;
    Notification::assertSentOnDemand(BookingClaimLink::class, function ($notification) use (&$url) {
        $url = $notification->url;

        return true;
    });
    $this->post($url)->assertRedirect(route('customer.account'));
    expect($booking->fresh()->customer_id)->toBe($customer->id);
});
