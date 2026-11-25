<?php

use App\Models\AirportTransfer;
use App\Models\Daytrip;
use App\Models\Destination;
use App\Models\Order;
use App\Models\TourActivity;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('public catalog lists active activities, day trips, and transfers in English', function () {
    $destination = Destination::query()->create([
        'name' => 'Ubud',
        'slug' => 'ubud',
        'is_active' => true,
    ]);

    TourActivity::query()->create([
        'destination_id' => $destination->id,
        'title' => 'Ayung River Rafting',
        'slug' => 'ayung-river-rafting',
        'price' => 500000,
        'is_active' => true,
    ]);

    $daytrip = Daytrip::query()->create([
        'title' => 'Ubud Culture Daytrip',
        'slug' => 'ubud-culture-daytrip',
        'price' => 800000,
        'is_active' => true,
    ]);

    AirportTransfer::query()->create([
        'title' => 'Airport to Ubud',
        'slug' => 'airport-to-ubud',
        'transfer_type' => AirportTransfer::TYPE_AIRPORT_PICKUP,
        'origin' => 'Ngurah Rai Airport',
        'destination_area' => 'Ubud',
        'vehicle_type' => 'Toyota Avanza',
        'max_passengers' => 4,
        'max_luggage' => 2,
        'one_way_price' => 350000,
        'return_price' => 550000,
        'is_active' => true,
    ]);

    TourActivity::query()->create([
        'destination_id' => $destination->id,
        'title' => 'Inactive Experience',
        'slug' => 'inactive-experience',
        'price' => 100000,
        'is_active' => false,
    ]);

    $this->get(route('catalog.index'))
        ->assertOk()
        ->assertSee('Ayung River Rafting')
        ->assertSee('Ubud Culture Daytrip')
        ->assertSee('Airport to Ubud')
        ->assertSee('Route-based pricing')
        ->assertSee('Choose your route to see fares')
        ->assertDontSee('IDR 350,000')
        ->assertSee('Browse all packages')
        ->assertDontSee('Pilih aktivitas')
        ->assertDontSee('Inactive Experience');

    $this->get(route('products.show', ['type' => 'daytrip', 'slug' => $daytrip->slug]))
        ->assertOk()
        ->assertSee('Plan your trip')
        ->assertDontSee('Rencanakan perjalanan')
        ->assertSee('IDR 800,000');
});

test('checkout snapshots the product price and calculates a 30 percent deposit server side', function () {
    $daytrip = Daytrip::query()->create([
        'title' => 'Ubud Culture Daytrip',
        'slug' => 'ubud-culture-daytrip',
        'price' => 250000,
        'discount_price' => 100000,
        'is_active' => true,
    ]);

    $response = $this->post(route('orders.store', ['type' => 'daytrip', 'slug' => $daytrip->slug]), [
        'customer_name' => 'Ayu Guest',
        'customer_email' => 'ayu@example.com',
        'customer_phone' => '+628123456789',
        'service_date' => now()->addDay()->toDateString(),
        'participants' => 2,
        'payment_option' => 'deposit',
        'total_amount' => 1,
    ]);

    $response->assertRedirect(route('orders.confirmation'));

    $order = Order::query()->firstOrFail();

    expect($order->product_name)->toBe('Ubud Culture Daytrip')
        ->and($order->product_type)->toBe('daytrip')
        ->and($order->product_id)->toBe($daytrip->id)
        ->and($order->unit_price)->toBe(100000)
        ->and($order->quantity)->toBe(2)
        ->and($order->total_amount)->toBe(200000)
        ->and($order->deposit_amount)->toBe(60000)
        ->and($order->payment_status)->toBe('unpaid');

    $this->get(route('orders.confirmation'))
        ->assertOk()
        ->assertSee('Booking received')
        ->assertDontSee('Pesanan diterima')
        ->assertSee($order->order_number)
        ->assertSee('60,000');
});

test('transfer booking requires at least one passenger', function () {
    $transfer = AirportTransfer::query()->create([
        'title' => 'Airport to Ubud',
        'slug' => 'airport-to-ubud-passenger-test',
        'transfer_type' => AirportTransfer::TYPE_AIRPORT_PICKUP,
        'origin' => 'Ngurah Rai International Airport (DPS)',
        'destination_area' => 'Ubud',
        'destination_place_id' => 'place-123',
        'vehicle_type' => 'Toyota Avanza',
        'max_passengers' => 4,
        'max_luggage' => 2,
        'one_way_price' => 350000,
        'return_price' => 550000,
        'is_active' => true,
    ]);

    $this->post(route('transfer-bookings.store'), [
        'transfer_type' => AirportTransfer::TYPE_AIRPORT_PICKUP,
        'airport_transfer_id' => $transfer->id,
        'destination_place_id' => 'place-123',
        'customer_name' => 'Budi Guest',
        'customer_phone' => '+628123456789',
        'service_date' => now()->addDay()->toDateString(),
        'service_time' => '10:30',
        'journey_type' => 'one_way',
        'passengers' => 0,
    ])->assertSessionHasErrors('passengers');

    $this->assertDatabaseCount('airport_transfer_bookings', 0);
    $this->assertDatabaseCount('orders', 0);
});
