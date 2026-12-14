<?php

use App\Models\AirportTransfer;
use App\Models\Daytrip;
use App\Models\Destination;
use App\Models\Order;
use App\Models\Region;
use App\Models\TourActivity;
use App\Services\BookingAlertMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('public catalog lists active activities and day trips but not transfers', function () {
    $destination = Destination::query()->create([
        'name' => 'Ubud',
        'slug' => 'ubud',
        'is_active' => true,
    ]);

    TourActivity::query()->create([
        'destination_id' => $destination->id,
        'title' => 'Ayung River Rafting',
        'slug' => 'ayung-river-rafting',
        'price' => 27.77,
        'is_active' => true,
    ]);

    $daytrip = Daytrip::query()->create([
        'title' => 'Ubud Culture Daytrip',
        'slug' => 'ubud-culture-daytrip',
        'price' => 44.44,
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
        'one_way_price' => 19.44,
        'return_price' => 30.55,
        'is_active' => true,
    ]);

    TourActivity::query()->create([
        'destination_id' => $destination->id,
        'title' => 'Inactive Experience',
        'slug' => 'inactive-experience',
        'price' => 5.55,
        'is_active' => false,
    ]);

    $this->get(route('catalog.index'))
        ->assertOk()
        ->assertSee('Ayung River Rafting')
        ->assertSee('0.0 out of 5, 0 reviews', false)
        ->assertSee('Ubud Culture Daytrip')
        ->assertDontSee('Airport to Ubud')
        ->assertDontSee('Route-based pricing')
        ->assertDontSee('Choose your route to see fares')
        ->assertDontSee('IDR 350,000')
        ->assertSee('Browse all packages')
        ->assertSee('Free Cancellation')
        ->assertSee('Pickup Available')
        ->assertSee('Guided Tour')
        ->assertSee('Led by expert local guide')
        ->assertDontSee('Pilih aktivitas')
        ->assertDontSee('Inactive Experience');

    $this->get(route('products.show', ['type' => 'daytrip', 'slug' => $daytrip->slug]))
        ->assertOk()
        ->assertSee('Plan your trip')
        ->assertSee('0.0 out of 5, 0 reviews', false)
        ->assertDontSee('Rencanakan perjalanan')
        ->assertSee('IDR 800,000');
});

test('homepage recommends active destinations with featured destinations first', function () {
    Destination::query()->create([
        'name' => 'Seminyak',
        'slug' => 'seminyak',
        'is_active' => true,
    ]);

    Destination::query()->create([
        'name' => 'Ubud',
        'slug' => 'ubud',
        'region_id' => Region::factory()->create(['name' => 'Gianyar'])->id,
        'short_description' => 'Rice terraces and local culture.',
        'is_featured' => true,
        'is_active' => true,
    ]);

    Destination::query()->create([
        'name' => 'Hidden Coast',
        'slug' => 'hidden-coast',
        'is_featured' => true,
        'is_active' => false,
    ]);

    $this->get(route('catalog.index'))
        ->assertOk()
        ->assertSeeInOrder(['Recommended destinations', 'Ubud', 'Seminyak'])
        ->assertSee('Gianyar')
        ->assertSee('Rice terraces and local culture.')
        ->assertDontSee('Hidden Coast');
});

test('checkout snapshots the product price and calculates a 30 percent deposit server side', function () {
    $daytrip = Daytrip::query()->create([
        'title' => 'Ubud Culture Daytrip',
        'slug' => 'ubud-culture-daytrip',
        'price' => 13.88,
        'pricing_tiers' => [
            ['min_people' => 1, 'max_people' => 2, 'discount_percentage' => 60],
        ],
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
        ->and($order->unit_price)->toBe('5.55')
        ->and($order->quantity)->toBe(2)
        ->and($order->total_amount)->toBe('11.10')
        ->and($order->deposit_amount)->toBe('3.33')
        ->and($order->payment_status)->toBe('unpaid');

    $this->get(route('orders.confirmation'))
        ->assertOk()
        ->assertSee('Booking received')
        ->assertDontSee('Pesanan diterima')
        ->assertSee($order->order_number)
        ->assertSee('60,000');
});

test('availability submits directly to checkout with the selected date and discounted total', function () {
    $daytrip = Daytrip::query()->create([
        'title' => 'Ubud Culture Daytrip',
        'slug' => 'ubud-culture-daytrip',
        'price' => 13.88,
        'pricing_tiers' => [
            ['min_people' => 1, 'max_people' => 2, 'discount_percentage' => 60],
        ],
        'is_active' => true,
    ]);
    $date = now()->addDay()->toDateString();
    $selection = ['type' => 'daytrip', 'slug' => $daytrip->slug, 'service_date' => $date, 'participants' => 2];

    $this->get(route('products.show', $selection + ['check_availability' => 1]))
        ->assertOk()
        ->assertSee('action="'.route('orders.create', ['type' => 'daytrip', 'slug' => $daytrip->slug]).'"', false)
        ->assertDontSee('Continue to checkout')
        ->assertDontSee('name="customer_name"', false);

    $this->get(route('orders.create', $selection))
        ->assertOk()
        ->assertSee('Checkout')
        ->assertSee('data-price-usd="11.10"', false)
        ->assertSee('name="customer_name"', false)
        ->assertSee('name="service_date" value="'.$date.'"', false)
        ->assertSee('name="participants" value="2"', false);
});

test('a configured day trip offers charter prices per vehicle and stores the selected option', function () {
    $daytrip = Daytrip::query()->create([
        'title' => 'Ubud Daytrip',
        'slug' => 'ubud-charter',
        'price' => '25.00',
        'car_charter_enabled' => true,
        'car_charter_rates' => [
            ['min_people' => 1, 'max_people' => 2, 'price' => '45.00'],
            ['min_people' => 3, 'max_people' => 5, 'price' => '70.00'],
        ],
        'is_active' => true,
    ]);
    $selection = [
        'type' => 'daytrip',
        'slug' => $daytrip->slug,
        'service_date' => now()->addDay()->toDateString(),
        'participants' => 3,
    ];

    $this->get(route('products.show', $selection))
        ->assertOk()
        ->assertSeeInOrder(['Number of travelers', 'Choose your trip', 'Day Trip', 'Car Charter Only', 'Checkout'])
        ->assertSee('name="booking_option" value="daytrip"', false)
        ->assertSee('name="booking_option" value="car_charter"', false)
        ->assertSee('data-price-usd="70.00"', false)
        ->assertSee('Entrance tickets and activities are not included.');

    $this->get(route('orders.create', $selection))
        ->assertOk()
        ->assertSee('Checkout')
        ->assertSee('data-price-usd="75.00"', false)
        ->assertDontSee('Choose your trip');

    $this->get(route('orders.create', $selection + ['booking_option' => 'car_charter']))
        ->assertOk()
        ->assertSee('Car Charter Only')
        ->assertSee('data-price-usd="70.00"', false)
        ->assertSee('booking_option=car_charter', false)
        ->assertSee('name="booking_option" value="car_charter"', false);

    $this->get(route('products.show', $selection + ['booking_option' => 'car_charter']))
        ->assertOk()
        ->assertSee('name="booking_option" value="car_charter" checked', false)
        ->assertSee('data-price-usd="70.00"', false);

    $this->get(route('orders.create', $selection + ['booking_option' => 'daytrip']))
        ->assertOk()
        ->assertSee('data-price-usd="75.00"', false)
        ->assertSee('name="booking_option" value="daytrip"', false);

    $this->post(route('orders.store', $selection), [
        'service_date' => $selection['service_date'],
        'participants' => 3,
        'booking_option' => 'car_charter',
        'customer_name' => 'Ayu Guest',
        'customer_email' => 'ayu@example.com',
        'customer_phone' => '+628123456789',
        'payment_option' => 'deposit',
        'total_amount' => '1.00',
    ])->assertRedirect(route('orders.confirmation'));

    $order = Order::query()->firstOrFail();
    expect($order->booking_option)->toBe('car_charter')
        ->and($order->quantity)->toBe(1)
        ->and($order->unit_price)->toBe('70.00')
        ->and($order->total_amount)->toBe('70.00')
        ->and($order->deposit_amount)->toBe('21.00');
    expect(app(BookingAlertMessage::class)->lines('Order (daytrip)', $order->order_number))
        ->toContain('Booking option: Car Charter Only', 'Total: USD 70.00');

    $this->get(route('orders.confirmation'))
        ->assertOk()
        ->assertSee('Car Charter Only')
        ->assertSee('data-price-usd="70.00"', false);
});

test('charter without a matching rate is booked as a quote with payment later', function () {
    $daytrip = Daytrip::query()->create([
        'title' => 'Ubud Daytrip',
        'slug' => 'ubud-quote',
        'price' => '25.00',
        'car_charter_enabled' => true,
        'car_charter_rates' => [['min_people' => 1, 'max_people' => 2, 'price' => '45.00']],
        'is_active' => true,
    ]);
    $selection = [
        'type' => 'daytrip', 'slug' => $daytrip->slug,
        'service_date' => now()->addDay()->toDateString(),
        'participants' => 3, 'booking_option' => 'car_charter',
    ];

    $this->get(route('products.show', $selection))
        ->assertOk()
        ->assertSee('Price to be confirmed by our team');

    $this->get(route('orders.create', $selection))
        ->assertOk()
        ->assertSee('Price to be confirmed by our team')
        ->assertDontSee('Pay a 30% deposit');

    $input = [
        'service_date' => $selection['service_date'],
        'participants' => 3,
        'booking_option' => 'car_charter',
        'customer_name' => 'Ayu Guest',
        'customer_email' => 'ayu@example.com',
        'customer_phone' => '+628123456789',
        'payment_option' => 'deposit',
    ];
    $this->post(route('orders.store', $selection), $input)->assertSessionHasErrors('payment_option');
    $this->assertDatabaseCount('orders', 0);

    $input['payment_option'] = 'pay_later';
    $this->post(route('orders.store', $selection), $input)->assertRedirect(route('orders.confirmation'));
    $order = Order::query()->firstOrFail();
    expect($order->unit_price)->toBeNull()
        ->and($order->total_amount)->toBeNull()
        ->and($order->deposit_amount)->toBeNull()
        ->and($order->payment_option)->toBe('pay_later');
    expect(app(BookingAlertMessage::class)->lines('Order (daytrip)', $order->order_number))
        ->toContain('Booking option: Car Charter Only', 'Total: awaiting confirmation');
    $this->get(route('orders.confirmation'))->assertOk()->assertSee('Price to be confirmed by our team');
});

test('disabled charter cannot be selected in checkout or submitted', function () {
    $daytrip = Daytrip::query()->create([
        'title' => 'Ubud Daytrip', 'slug' => 'no-charter', 'price' => '25.00', 'is_active' => true,
    ]);
    $selection = [
        'type' => 'daytrip', 'slug' => $daytrip->slug,
        'service_date' => now()->addDay()->toDateString(),
        'participants' => 1, 'booking_option' => 'car_charter',
    ];

    $this->get(route('orders.create', $selection))->assertSessionHasErrors('booking_option');
    $this->post(route('orders.store', $selection), [
        'service_date' => $selection['service_date'],
        'participants' => 1,
        'booking_option' => 'car_charter',
        'customer_name' => 'Ayu Guest',
        'customer_email' => 'ayu@example.com',
        'customer_phone' => '+628123456789',
        'payment_option' => 'pay_later',
    ])->assertSessionHasErrors('booking_option');
    $this->assertDatabaseCount('orders', 0);
});

test('availability and checkout reject invalid dates and traveler counts', function () {
    $daytrip = Daytrip::query()->create([
        'title' => 'Ubud Culture Daytrip',
        'slug' => 'ubud-culture-daytrip',
        'price' => 13.88,
        'is_active' => true,
    ]);
    $selection = [
        'type' => 'daytrip',
        'slug' => $daytrip->slug,
        'service_date' => now()->subDay()->toDateString(),
        'participants' => 31,
    ];

    $this->from(route('products.show', ['type' => 'daytrip', 'slug' => $daytrip->slug]))
        ->get(route('products.show', $selection + ['check_availability' => 1]))
        ->assertSessionHasErrors(['service_date', 'participants']);

    $this->from(route('products.show', ['type' => 'daytrip', 'slug' => $daytrip->slug]))
        ->get(route('orders.create', $selection))
        ->assertSessionHasErrors(['service_date', 'participants']);

    $this->assertDatabaseCount('orders', 0);
});

test('product price details reflect the selected number of travelers', function () {
    $daytrip = Daytrip::query()->create([
        'title' => 'Ubud Culture Daytrip',
        'slug' => 'ubud-culture-daytrip',
        'price' => 13.88,
        'pricing_tiers' => [
            ['min_people' => 1, 'max_people' => 2, 'discount_percentage' => 60],
        ],
        'is_active' => true,
    ]);

    $this->get(route('products.show', [
        'type' => 'daytrip',
        'slug' => $daytrip->slug,
        'participants' => 2,
    ]))
        ->assertOk()
        ->assertSee('data-price-usd="11.10"', false)
        ->assertSee('data-price-usd="27.76"', false)
        ->assertSee('Original price per traveler')
        ->assertSee('Discounted price per traveler')
        ->assertSee('Original total')
        ->assertSee('data-booking-traveler-count>2</span>', false)
        ->assertSee('Total price');
});

test('product price details do not show a discount when the product has no discount', function () {
    $daytrip = Daytrip::query()->create([
        'title' => 'Ubud Culture Daytrip',
        'slug' => 'ubud-culture-daytrip',
        'price' => 13.88,
        'is_active' => true,
    ]);

    $this->get(route('products.show', [
        'type' => 'daytrip',
        'slug' => $daytrip->slug,
        'participants' => 2,
    ]))
        ->assertOk()
        ->assertSee('data-price-usd="27.76"', false)
        ->assertDontSee('Original total')
        ->assertDontSee('Discounted price per traveler');
});

test('checkout rejects an inactive product', function () {
    $daytrip = Daytrip::query()->create([
        'title' => 'Inactive Daytrip',
        'slug' => 'inactive-daytrip',
        'price' => 13.88,
        'is_active' => false,
    ]);

    $this->get(route('orders.create', [
        'type' => 'daytrip',
        'slug' => $daytrip->slug,
        'service_date' => now()->addDay()->toDateString(),
        'participants' => 1,
    ]))->assertNotFound();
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
        'one_way_price' => 19.44,
        'return_price' => 30.55,
        'is_active' => true,
    ]);

    $this->post(route('transfer-bookings.store'), [
        'transfer_type' => AirportTransfer::TYPE_AIRPORT_PICKUP,
        'airport_transfer_id' => $transfer->id,
        'destination_place_id' => 'place-123',
        'customer_name' => 'Budi Guest',
        'customer_email' => 'budi@example.com',
        'customer_phone' => '+628123456789',
        'service_date' => now()->addDay()->toDateString(),
        'service_time' => '10:30',
        'journey_type' => 'one_way',
        'passengers' => 0,
    ])->assertSessionHasErrors('passengers');

    $this->assertDatabaseCount('airport_transfer_bookings', 0);
    $this->assertDatabaseCount('orders', 0);
});
