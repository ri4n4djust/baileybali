<?php

use App\Models\AirportTransfer;
use App\Models\AirportTransferBooking;
use App\Models\Customer;
use App\Models\Daytrip;
use App\Models\Order;
use App\Models\Region;
use App\Notifications\CustomerPasswordReset;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;

uses(RefreshDatabase::class);

test('guest order creates a passwordless customer who can request a password reset', function () {
    Notification::fake();
    config(['mail.default' => 'smtp', 'services.booking_alerts.enabled' => false]);
    $daytrip = Daytrip::create(['title' => 'Trip', 'slug' => 'guest-trip', 'price' => 10, 'is_active' => true]);
    $this->post(route('orders.store', ['type' => 'daytrip', 'slug' => $daytrip->slug]), [
        'customer_name' => 'Guest', 'customer_email' => 'GUEST@example.com', 'customer_phone' => '+628123456789',
        'service_date' => now()->addDay()->toDateString(), 'participants' => 1, 'payment_option' => 'pay_later',
    ])->assertRedirect(route('orders.confirmation'));

    $customer = Customer::where('email', 'guest@example.com')->firstOrFail();
    expect($customer->name)->toBe('Guest')
        ->and($customer->phone)->toBe('+628123456789')
        ->and($customer->password)->toBeNull()
        ->and(Order::firstOrFail()->customer_id)->toBeNull();
    $this->assertGuest('customer');
    $this->post(route('customer.password.email'), ['email' => 'GUEST@example.com'])->assertSessionHas('status');
    Notification::assertSentTo($customer, CustomerPasswordReset::class);
    $token = Password::broker('customers')->createToken($customer);
    $this->post(route('customer.password.update'), [
        'email' => 'GUEST@example.com', 'token' => $token,
        'password' => 'new-password', 'password_confirmation' => 'new-password',
    ])->assertRedirect(route('login'));
    $this->post(route('customer.login'), ['email' => 'GUEST@example.com', 'password' => 'new-password'])
        ->assertRedirect(route('customer.account'));
    $this->assertAuthenticatedAs($customer, 'customer');
});

test('guest orders reuse existing accounts without changing their profile or granting booking access', function () {
    config(['services.booking_alerts.enabled' => false]);
    $customer = Customer::factory()->create(['email' => 'Existing@Example.com', 'name' => 'Original', 'phone' => '111']);
    $daytrip = Daytrip::create(['title' => 'Trip', 'slug' => 'existing-trip', 'price' => 10, 'is_active' => true]);
    $this->post(route('orders.store', ['type' => 'daytrip', 'slug' => $daytrip->slug]), [
        'customer_name' => 'Other name', 'customer_email' => 'existing@example.com', 'customer_phone' => '222',
        'service_date' => now()->addDay()->toDateString(), 'participants' => 1, 'payment_option' => 'pay_later',
    ])->assertRedirect(route('orders.confirmation'));
    expect(Customer::count())->toBe(1)
        ->and($customer->fresh()->name)->toBe('Original')
        ->and($customer->fresh()->phone)->toBe('111')
        ->and(Order::firstOrFail()->customer_id)->toBeNull();
});

test('email is required for orders and transfer bookings', function () {
    $daytrip = Daytrip::create(['title' => 'Trip', 'slug' => 'required-email', 'price' => 10, 'is_active' => true]);
    $this->post(route('orders.store', ['type' => 'daytrip', 'slug' => $daytrip->slug]), [
        'customer_name' => 'Guest', 'customer_phone' => '12345678',
        'service_date' => now()->addDay()->toDateString(), 'participants' => 1, 'payment_option' => 'pay_later',
    ])->assertSessionHasErrors('customer_email');
    $this->post(route('transfer-bookings.store'), ['transfer_type' => AirportTransfer::TYPE_AIRPORT_PICKUP])
        ->assertSessionHasErrors('customer_email');
    $this->assertDatabaseCount('customers', 0);
    $this->assertDatabaseCount('orders', 0);
    $this->assertDatabaseCount('airport_transfer_bookings', 0);
});

test('guest transfer booking creates a customer account', function () {
    config(['services.google_maps.api_key' => 'test-key', 'services.booking_alerts.enabled' => false]);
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
    $transfer = AirportTransfer::create([
        'title' => 'Airport Pickup', 'slug' => 'guest-pickup',
        'transfer_type' => AirportTransfer::TYPE_AIRPORT_PICKUP,
        'origin' => 'Airport', 'destination_area' => 'Ubud', 'destination_place_id' => 'place-123',
        'destination_region_id' => $region->id,
        'vehicle_type' => 'Car', 'max_passengers' => 4, 'max_luggage' => 2,
        'one_way_price' => 20, 'return_price' => 30, 'is_active' => true,
    ]);
    $this->post(route('transfer-bookings.store'), [
        'transfer_type' => AirportTransfer::TYPE_AIRPORT_PICKUP, 'airport_transfer_id' => $transfer->id,
        'destination_place_id' => 'place-123', 'customer_name' => 'Guest',
        'customer_email' => 'transfer@example.com', 'customer_phone' => '12345678',
        'service_date' => now()->addDay()->toDateString(), 'service_time' => '10:30',
        'journey_type' => 'one_way', 'passengers' => 2,
    ])->assertRedirect(route('transfer-booking.confirmation'));
    $this->assertDatabaseHas('customers', ['email' => 'transfer@example.com', 'phone' => '12345678', 'password' => null]);
    expect(AirportTransferBooking::firstOrFail()->customer_id)->toBeNull();
    Http::assertSentCount(1);
});

test('guest customer creation rolls back if booking alerts fail', function () {
    config([
        'services.booking_alerts.enabled' => true,
        'queue.connections.database.connection' => 'different-connection',
    ]);
    $daytrip = Daytrip::create(['title' => 'Trip', 'slug' => 'rollback-account', 'price' => 10, 'is_active' => true]);
    $this->post(route('orders.store', ['type' => 'daytrip', 'slug' => $daytrip->slug]), [
        'customer_name' => 'Guest', 'customer_email' => 'rollback@example.com', 'customer_phone' => '12345678',
        'service_date' => now()->addDay()->toDateString(), 'participants' => 1, 'payment_option' => 'pay_later',
    ])->assertInternalServerError();
    $this->assertDatabaseCount('customers', 0);
    $this->assertDatabaseCount('orders', 0);
});

test('historical booking import is repeatable and does not change existing accounts or booking ownership', function () {
    $existing = Customer::factory()->create(['email' => 'EXISTING@example.com', 'name' => 'Original', 'phone' => '111']);
    $old = Order::factory()->create(['customer_name' => 'Old guest', 'customer_email' => 'old@example.com', 'customer_phone' => '222']);
    Order::factory()->create(['customer_email' => 'existing@example.com']);
    Order::factory()->create(['customer_email' => null]);
    $transfer = AirportTransferBooking::create([
        'booking_number' => 'TR-OLD', 'transfer_name' => 'Airport pickup',
        'transfer_type' => AirportTransfer::TYPE_AIRPORT_PICKUP,
        'origin' => 'Airport', 'destination' => 'Ubud', 'vehicle_type' => 'Car',
        'service_date' => now()->addDay()->toDateString(), 'service_time' => '10:30',
        'passengers' => 2, 'unit_price' => 25, 'customer_name' => 'Transfer guest',
        'customer_email' => 'transfer-old@example.com', 'customer_phone' => '333',
    ]);

    $this->artisan('bookings:provision-customers')->assertExitCode(0);
    $this->artisan('bookings:provision-customers')->assertExitCode(0);

    $this->assertDatabaseHas('customers', ['email' => 'old@example.com', 'name' => 'Old guest', 'phone' => '222', 'password' => null]);
    $this->assertDatabaseHas('customers', ['email' => 'transfer-old@example.com', 'name' => 'Transfer guest', 'phone' => '333', 'password' => null]);
    expect(Customer::count())->toBe(3)
        ->and($existing->fresh()->name)->toBe('Original')
        ->and($existing->fresh()->phone)->toBe('111')
        ->and($old->fresh()->customer_id)->toBeNull()
        ->and($transfer->fresh()->customer_id)->toBeNull();
});

test('historical import reports invalid email addresses without creating invalid accounts', function () {
    Order::factory()->create(['customer_email' => 'not-an-email']);
    $this->artisan('bookings:provision-customers')
        ->expectsOutputToContain('invalid email: 1')
        ->assertExitCode(1);
    $this->assertDatabaseCount('customers', 0);
});
