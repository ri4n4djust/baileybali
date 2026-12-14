<?php

use App\Filament\Resources\AirportTransfers\Pages\CreateAirportTransfer;
use App\Models\AirportTransfer;
use App\Models\AirportTransferBooking;
use App\Models\Destination;
use App\Models\Region;
use App\Models\TourActivity;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('destination activity and transfer media are cleaned up when replaced or deleted', function () {
    Storage::fake('s3');

    $destination = Destination::query()->create([
        'name' => 'Ubud',
        'slug' => 'ubud',
        'thumbnail' => 'destinations/thumbnails/old-destination.jpg',
        'gallery' => ['destinations/gallery/old-destination.jpg'],
        'is_active' => true,
    ]);
    Storage::disk('s3')->put('destinations/thumbnails/old-destination.jpg', 'old');
    Storage::disk('s3')->put('destinations/gallery/old-destination.jpg', 'old');

    $destination->update([
        'thumbnail' => 'destinations/thumbnails/new-destination.jpg',
        'gallery' => [],
    ]);
    Storage::disk('s3')->put('destinations/thumbnails/new-destination.jpg', 'new');

    Storage::disk('s3')->assertMissing('destinations/thumbnails/old-destination.jpg');
    Storage::disk('s3')->assertMissing('destinations/gallery/old-destination.jpg');

    $activity = TourActivity::query()->create([
        'destination_id' => $destination->id,
        'title' => 'Waterfall Tour',
        'slug' => 'waterfall-tour',
        'price' => 25,
        'thumbnail' => 'tour-activities/thumbnails/old-activity.jpg',
        'gallery' => ['tour-activities/gallery/old-activity.jpg'],
        'is_active' => true,
    ]);
    Storage::disk('s3')->put('tour-activities/thumbnails/old-activity.jpg', 'old');
    Storage::disk('s3')->put('tour-activities/gallery/old-activity.jpg', 'old');

    $activity->update([
        'thumbnail' => null,
        'gallery' => [],
    ]);

    Storage::disk('s3')->assertMissing('tour-activities/thumbnails/old-activity.jpg');
    Storage::disk('s3')->assertMissing('tour-activities/gallery/old-activity.jpg');

    $destination->delete();
    Storage::disk('s3')->assertMissing('destinations/thumbnails/new-destination.jpg');

    $transfer = AirportTransfer::query()->create([
        'title' => 'Airport to Ubud',
        'slug' => 'airport-to-ubud-media-cleanup',
        'transfer_type' => AirportTransfer::TYPE_AIRPORT_PICKUP,
        'origin' => 'Ngurah Rai Airport',
        'destination_area' => 'Ubud',
        'vehicle_type' => 'Toyota Avanza',
        'max_passengers' => 4,
        'max_luggage' => 2,
        'one_way_price' => 25,
        'return_price' => 30,
        'thumbnail' => 'transfers/old-transfer.jpg',
        'is_active' => true,
    ]);
    Storage::disk('s3')->put('transfers/old-transfer.jpg', 'old');

    $transfer->delete();

    Storage::disk('s3')->assertMissing('transfers/old-transfer.jpg');
});

test('airport transfer stores place names coordinates and separate fares', function () {
    $transfer = AirportTransfer::query()->create([
        'title' => 'Ubud Hotel Transfer',
        'slug' => 'ubud-hotel-transfer',
        'transfer_type' => AirportTransfer::TYPE_HOTEL_TO_HOTEL,
        'origin' => 'Ubud Palace Hotel',
        'origin_latitude' => -8.5069,
        'origin_longitude' => 115.2625,
        'destination_area' => 'Tegallalang Resort',
        'destination_latitude' => -8.4333,
        'destination_longitude' => 115.2797,
        'vehicle_type' => 'Toyota Avanza',
        'max_passengers' => 4,
        'max_luggage' => 2,
        'one_way_price' => 19.44,
        'return_price' => 30.55,
        'is_active' => true,
    ]);

    expect($transfer->origin)->toBe('Ubud Palace Hotel')
        ->and((float) $transfer->origin_latitude)->toBe(-8.5069)
        ->and((float) $transfer->destination_longitude)->toBe(115.2797)
        ->and($transfer->one_way_price)->toBe('19.44')
        ->and($transfer->return_price)->toBe('30.55');
});

test('Filament saves the destination region for airport transfers', function () {
    $this->actingAs(User::factory()->create());
    $region = Region::factory()->create(['name' => 'Seminyak']);

    Livewire::test(CreateAirportTransfer::class)
        ->fillForm([
            'title' => 'Airport Seminyak Transfer',
            'slug' => 'airport-seminyak-transfer',
            'transfer_type' => AirportTransfer::TYPE_AIRPORT_PICKUP,
            'origin' => 'Ngurah Rai International Airport (DPS)',
            'origin_latitude' => -8.7482,
            'origin_longitude' => 115.1675,
            'destination_region_id' => $region->id,
            'vehicle_type' => 'Avanza',
            'max_passengers' => 4,
            'max_luggage' => 2,
            'one_way_price' => 19.44,
            'return_price' => 27.77,
            'is_active' => true,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $this->assertDatabaseHas('airport_transfers', [
        'slug' => 'airport-seminyak-transfer',
        'destination_area' => 'Seminyak',
        'destination_region_id' => $region->id,
        'destination_place_id' => null,
        'origin_latitude' => -8.7482,
        'origin_longitude' => 115.1675,
        'destination_latitude' => null,
        'destination_longitude' => null,
    ]);

    $this->assertDatabaseHas('airport_transfers', [
        'slug' => 'airport-seminyak-transfer',
        'destination_area' => 'Seminyak',
    ]);
});

test('Filament saves both regions for hotel transfer endpoints', function () {
    $this->actingAs(User::factory()->create());
    $origin = Region::factory()->create(['name' => 'Seminyak']);
    $destination = Region::factory()->create(['name' => 'Ubud']);

    Livewire::test(CreateAirportTransfer::class)
        ->fillForm([
            'title' => 'Seminyak to Ubud Transfer',
            'slug' => 'seminyak-to-ubud-transfer',
            'transfer_type' => AirportTransfer::TYPE_HOTEL_TO_HOTEL,
            'origin_region_id' => $origin->id,
            'destination_region_id' => $destination->id,
            'vehicle_type' => 'Avanza',
            'max_passengers' => 4,
            'max_luggage' => 2,
            'one_way_price' => 33.33,
            'return_price' => 55.55,
            'is_active' => true,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $this->assertDatabaseHas('airport_transfers', [
        'slug' => 'seminyak-to-ubud-transfer',
        'origin' => 'Seminyak',
        'origin_region_id' => $origin->id,
        'origin_place_id' => null,
        'origin_latitude' => null,
        'origin_longitude' => null,
        'destination_area' => 'Ubud',
        'destination_region_id' => $destination->id,
        'destination_place_id' => null,
        'destination_latitude' => null,
        'destination_longitude' => null,
        'origin_hotel_id' => null,
        'destination_hotel_id' => null,
    ]);
});

test('transfer page shows fleet information and customer location fields', function () {
    foreach ([
        ['airport_pickup', 'Airport Pickup'],
        ['airport_dropoff', 'Airport Drop-off'],
        ['hotel_to_hotel', 'Hotel to Hotel'],
    ] as [$type, $title]) {
        AirportTransfer::query()->create([
            'title' => $title,
            'slug' => str($title)->slug(),
            'transfer_type' => $type,
            'origin' => 'Ngurah Rai Airport',
            'destination_area' => 'Ubud',
            'origin_place_id' => $type === AirportTransfer::TYPE_AIRPORT_DROPOFF ? 'pickup-'.$type : null,
            'destination_place_id' => $type === AirportTransfer::TYPE_AIRPORT_PICKUP || $type === AirportTransfer::TYPE_HOTEL_TO_HOTEL
                ? 'dropoff-'.$type
                : null,
            'vehicle_type' => 'Toyota Avanza',
            'max_passengers' => 4,
            'max_luggage' => 2,
            'one_way_price' => 19.44,
            'return_price' => 30.55,
            'is_active' => true,
        ]);
    }

    $this->get(route('transfers.index'))
        ->assertOk()
        ->assertSee('Airport Pickup')
        ->assertSee('Airport Drop-off')
        ->assertSee('Hotel to Hotel')
        ->assertSee('Transfer information')
        ->assertDontSee('One-way price')
        ->assertDontSee('Return price')
        ->assertSee('Remarks / Terms & Conditions')
        ->assertSee('Fares are per vehicle, not per person, and include the car, driver, gasoline, and parking fees.')
        ->assertSee('Fares depend on the number of passengers. Our team assigns a suitable vehicle.')
        ->assertSee('A surcharge of')
        ->assertSee('data-price-usd="15.00"', false)
        ->assertSee('IDR 270,000')
        ->assertDontSee('IDR 350,000')
        ->assertDontSee('IDR 550,000')
        ->assertSee('Route fare')
        ->assertSee('Choose a location and passenger count to check the fare.')
        ->assertSee('name="airport_transfer_id"', false)
        ->assertSee('Request transfer booking')
        ->assertDontSee('Rate area route');

    $this->get(route('transfers.show', ['airportTransfer' => 'hotel-to-hotel']))
        ->assertRedirect(route('transfers.index'));

    $this->get(route('products.show', ['type' => 'transfer', 'slug' => 'airport-pickup']))
        ->assertRedirect(route('transfers.index'));
});

test('transfer booking is stored independently from orders and snapshots transfer details', function () {
    config(['services.google_maps.api_key' => 'test-key']);
    $region = Region::factory()->create(['name' => 'Ubud']);
    Http::fake([
        'places.googleapis.com/v1/places/place-123' => Http::response([
            'displayName' => ['text' => 'Ubud Palace Hotel'],
            'addressComponents' => [
                ['longText' => 'Ubud', 'types' => ['administrative_area_level_3']],
                ['longText' => 'Bali', 'types' => ['administrative_area_level_1']],
                ['shortText' => 'ID', 'types' => ['country']],
            ],
            'location' => [
                'latitude' => -8.5069,
                'longitude' => 115.2625,
            ],
        ]),
    ]);

    $transfer = AirportTransfer::query()->create([
        'title' => 'Airport Pickup',
        'slug' => 'airport-pickup-ubud',
        'transfer_type' => AirportTransfer::TYPE_AIRPORT_PICKUP,
        'origin' => 'Ngurah Rai International Airport (DPS)',
        'destination_area' => 'Ubud',
        'destination_region_id' => $region->id,
        'destination_place_id' => 'place-123',
        'vehicle_type' => 'Toyota Avanza',
        'max_passengers' => 4,
        'max_luggage' => 2,
        'one_way_price' => 19.44,
        'return_price' => 30.55,
        'is_active' => true,
    ]);

    $response = $this->post(route('transfer-bookings.store'), [
        'transfer_type' => AirportTransfer::TYPE_AIRPORT_PICKUP,
        'airport_transfer_id' => $transfer->id,
        'destination_place_id' => 'place-123',
        'customer_name' => 'Ayu Guest',
        'customer_email' => 'ayu@example.com',
        'customer_phone' => '+628123456789',
        'service_date' => now()->addDay()->toDateString(),
        'service_time' => '10:30',
        'journey_type' => 'return',
        'return_date' => now()->addDays(2)->toDateString(),
        'return_time' => '16:00',
        'passengers' => 3,
        'flight_number' => 'GA410',
        'customer_note' => 'Two suitcases',
    ]);

    $response->assertRedirect(route('transfer-booking.confirmation'))
        ->assertSessionHas('transfer_booking_confirmation_number');

    $booking = AirportTransferBooking::query()->firstOrFail();

    expect($booking->transfer_name)->toBe('Airport Pickup')
        ->and($booking->transfer_type)->toBe(AirportTransfer::TYPE_AIRPORT_PICKUP)
        ->and($booking->origin)->toBe('Ngurah Rai International Airport (DPS)')
        ->and($booking->origin_area)->toBe('Ngurah Rai International Airport (DPS)')
        ->and($booking->destination)->toBe('Ubud Palace Hotel')
        ->and($booking->destination_area)->toBe('Ubud Palace Hotel')
        ->and((float) $booking->destination_latitude)->toBe(-8.5069)
        ->and($booking->airport_transfer_id)->toBe($transfer->id)
        ->and($booking->transfer_area_rate_id)->toBeNull()
        ->and($booking->vehicle_type)->toBe('To be assigned')
        ->and($booking->journey_type)->toBe('return')
        ->and($booking->return_date->toDateString())->toBe(now()->addDays(2)->toDateString())
        ->and($booking->unit_price)->toBe('30.55')
        ->and($booking->passengers)->toBe(3)
        ->and($booking->status)->toBe('pending');

    $this->assertDatabaseCount('orders', 0);

    $this->get(route('transfer-booking.confirmation'))
        ->assertOk()
        ->assertSee('Transfer request received')
        ->assertSee($booking->booking_number)
        ->assertSee('Return')
        ->assertSee('IDR 550,000');
});

test('hotel-to-hotel booking stores both customer-selected Google Places locations', function () {
    config(['services.google_maps.api_key' => 'test-key']);
    $originRegion = Region::factory()->create(['name' => 'Seminyak']);
    $destinationRegion = Region::factory()->create(['name' => 'Ubud']);
    Http::fake([
        'places.googleapis.com/v1/places/origin-123' => Http::response([
            'displayName' => ['text' => 'Seminyak Hotel'],
            'addressComponents' => [
                ['longText' => 'Seminyak', 'types' => ['administrative_area_level_4']],
                ['longText' => 'Bali', 'types' => ['administrative_area_level_1']],
                ['shortText' => 'ID', 'types' => ['country']],
            ],
            'location' => ['latitude' => -8.6913, 'longitude' => 115.1681],
        ]),
        'places.googleapis.com/v1/places/destination-456' => Http::response([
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
        'title' => 'Seminyak to Ubud',
        'slug' => 'seminyak-to-ubud',
        'transfer_type' => AirportTransfer::TYPE_HOTEL_TO_HOTEL,
        'origin' => 'Seminyak Hotel',
        'origin_region_id' => $originRegion->id,
        'origin_place_id' => 'origin-123',
        'destination_area' => 'Ubud Hotel',
        'destination_region_id' => $destinationRegion->id,
        'destination_place_id' => 'destination-456',
        'vehicle_type' => 'Toyota Avanza',
        'max_passengers' => 4,
        'max_luggage' => 2,
        'one_way_price' => 33.33,
        'return_price' => 55.55,
        'is_active' => true,
    ]);

    $this->post(route('transfer-bookings.store'), [
        'transfer_type' => AirportTransfer::TYPE_HOTEL_TO_HOTEL,
        'airport_transfer_id' => $transfer->id,
        'origin_place_id' => 'origin-123',
        'destination_place_id' => 'destination-456',
        'customer_name' => 'Ayu Guest',
        'customer_email' => 'ayu@example.com',
        'customer_phone' => '+628123456789',
        'service_date' => now()->addDay()->toDateString(),
        'service_time' => '10:30',
        'journey_type' => 'one_way',
        'passengers' => 2,
    ])->assertRedirect(route('transfer-booking.confirmation'));

    $booking = AirportTransferBooking::query()->firstOrFail();

    expect($booking->origin)->toBe('Seminyak Hotel')
        ->and($booking->destination)->toBe('Ubud Hotel')
        ->and($booking->origin_area)->toBe('Seminyak Hotel')
        ->and($booking->destination_area)->toBe('Ubud Hotel')
        ->and((float) $booking->origin_latitude)->toBe(-8.6913)
        ->and((float) $booking->destination_latitude)->toBe(-8.5069)
        ->and($booking->unit_price)->toBe('33.33');
});

test('airport drop-off booking lets the customer select the pickup location', function () {
    config(['services.google_maps.api_key' => 'test-key']);
    $region = Region::factory()->create(['name' => 'Seminyak']);
    Http::fake([
        'places.googleapis.com/v1/places/pickup-123' => Http::response([
            'displayName' => ['text' => 'Seminyak Hotel'],
            'addressComponents' => [
                ['longText' => 'Seminyak', 'types' => ['administrative_area_level_4']],
                ['longText' => 'Bali', 'types' => ['administrative_area_level_1']],
                ['shortText' => 'ID', 'types' => ['country']],
            ],
            'location' => ['latitude' => -8.6913, 'longitude' => 115.1681],
        ]),
    ]);

    $transfer = AirportTransfer::query()->create([
        'title' => 'Seminyak to Airport',
        'slug' => 'seminyak-to-airport',
        'transfer_type' => AirportTransfer::TYPE_AIRPORT_DROPOFF,
        'origin' => 'Seminyak Hotel',
        'origin_region_id' => $region->id,
        'origin_place_id' => 'pickup-123',
        'destination_area' => 'Ngurah Rai International Airport (DPS)',
        'vehicle_type' => 'Toyota Avanza',
        'max_passengers' => 4,
        'max_luggage' => 2,
        'one_way_price' => 19.44,
        'return_price' => 33.33,
        'is_active' => true,
    ]);

    $this->post(route('transfer-bookings.store'), [
        'transfer_type' => AirportTransfer::TYPE_AIRPORT_DROPOFF,
        'airport_transfer_id' => $transfer->id,
        'origin_place_id' => 'pickup-123',
        'customer_name' => 'Ayu Guest',
        'customer_email' => 'ayu@example.com',
        'customer_phone' => '+628123456789',
        'service_date' => now()->addDay()->toDateString(),
        'service_time' => '10:30',
        'journey_type' => 'one_way',
        'passengers' => 2,
    ])->assertRedirect(route('transfer-booking.confirmation'));

    $booking = AirportTransferBooking::query()->firstOrFail();

    expect($booking->origin)->toBe('Seminyak Hotel')
        ->and($booking->origin_area)->toBe('Seminyak Hotel')
        ->and($booking->destination)->toBe('Ngurah Rai International Airport (DPS)')
        ->and($booking->destination_area)->toBe('Ngurah Rai International Airport (DPS)')
        ->and($booking->airport_transfer_id)->toBe($transfer->id)
        ->and($booking->unit_price)->toBe('19.44');
});

test('route price uses the selected Google location region and excludes inactive transfers', function () {
    config(['services.google_maps.api_key' => 'test-key']);
    Http::preventStrayRequests();
    Http::fake([
        'places.googleapis.com/v1/places/place-seminyak' => Http::response([
            'displayName' => ['text' => 'Seminyak Hotel'],
            'addressComponents' => [
                ['longText' => 'Seminyak', 'types' => ['administrative_area_level_4']],
                ['longText' => 'Bali', 'types' => ['administrative_area_level_1']],
                ['shortText' => 'ID', 'types' => ['country']],
            ],
            'location' => ['latitude' => -8.6913, 'longitude' => 115.1681],
        ]),
    ]);
    $region = Region::factory()->create(['name' => 'Seminyak']);
    $transfer = AirportTransfer::query()->create([
        'title' => 'Airport to Seminyak',
        'slug' => 'airport-to-seminyak',
        'transfer_type' => AirportTransfer::TYPE_AIRPORT_PICKUP,
        'origin' => 'Ngurah Rai International Airport (DPS)',
        'destination_area' => 'Seminyak',
        'destination_region_id' => $region->id,
        'destination_place_id' => 'place-seminyak',
        'vehicle_type' => 'Toyota Avanza',
        'max_passengers' => 4,
        'max_luggage' => 2,
        'one_way_price' => 25.00,
        'return_price' => 30.55,
        'is_active' => true,
    ]);

    AirportTransfer::query()->create([
        'title' => 'Inactive Airport to Seminyak',
        'slug' => 'inactive-airport-to-seminyak',
        'transfer_type' => AirportTransfer::TYPE_AIRPORT_PICKUP,
        'origin' => 'Ngurah Rai International Airport (DPS)',
        'destination_area' => 'Seminyak',
        'destination_region_id' => $region->id,
        'destination_place_id' => 'place-seminyak',
        'vehicle_type' => 'Toyota Avanza',
        'max_passengers' => 4,
        'max_luggage' => 2,
        'one_way_price' => 1,
        'return_price' => 1,
        'is_active' => false,
    ]);

    $this->getJson(route('transfer-route-price', [
        'transfer_type' => AirportTransfer::TYPE_AIRPORT_PICKUP,
        'destination_place_id' => 'place-seminyak',
    ]))
        ->assertOk()
        ->assertJsonPath('matched', true)
        ->assertJsonPath('airport_transfer_id', $transfer->id)
        ->assertJsonPath('one_way_price', '25.00')
        ->assertJsonPath('return_price', '30.55');

    config(['services.google_maps.api_key' => 'test-key']);
    Http::preventStrayRequests();
    Http::fake([
        'places.googleapis.com/v1/places/unconfigured-place' => Http::response([
            'displayName' => ['text' => 'Canggu Guesthouse'],
            'formattedAddress' => 'Canggu, Kuta Utara, Badung Regency, Bali, Indonesia',
            'location' => [
                'latitude' => -8.6478,
                'longitude' => 115.1385,
            ],
        ]),
    ]);

    $this->getJson(route('transfer-route-price', [
        'transfer_type' => AirportTransfer::TYPE_AIRPORT_PICKUP,
        'destination_place_id' => 'unconfigured-place',
    ]))
        ->assertOk()
        ->assertJsonPath('matched', false)
        ->assertJsonPath('message', 'No active fare matches the selected area. Please contact our team.');
});

test('route price resolves a hotel place ID to its configured region', function () {
    config(['services.google_maps.api_key' => 'test-key']);
    $region = Region::factory()->create(['name' => 'Seminyak']);
    Http::preventStrayRequests();
    Http::fake([
        'places.googleapis.com/v1/places/seminyak-hotel-place' => Http::response([
            'displayName' => ['text' => 'Seminyak Guesthouse'],
            'formattedAddress' => 'Jalan Kayu Aya, Seminyak, Kuta, Badung Regency, Bali, Indonesia',
            'addressComponents' => [
                ['longText' => 'Seminyak', 'types' => ['administrative_area_level_4']],
                ['longText' => 'Bali', 'types' => ['administrative_area_level_1']],
                ['shortText' => 'ID', 'types' => ['country']],
            ],
            'location' => [
                'latitude' => -8.6913,
                'longitude' => 115.1681,
            ],
        ]),
    ]);

    $transfer = AirportTransfer::query()->create([
        'title' => 'Airport to Seminyak',
        'slug' => 'airport-to-seminyak-area-match',
        'transfer_type' => AirportTransfer::TYPE_AIRPORT_PICKUP,
        'origin' => 'Ngurah Rai International Airport (DPS)',
        'destination_area' => 'Seminyak, Bali',
        'destination_region_id' => $region->id,
        'destination_place_id' => 'seminyak-area-place',
        'vehicle_type' => 'Toyota Avanza',
        'max_passengers' => 4,
        'max_luggage' => 2,
        'one_way_price' => 25.00,
        'return_price' => 30.55,
        'is_active' => true,
    ]);

    $this->getJson(route('transfer-route-price', [
        'transfer_type' => AirportTransfer::TYPE_AIRPORT_PICKUP,
        'destination_place_id' => 'seminyak-hotel-place',
    ]))
        ->assertOk()
        ->assertJsonPath('matched', true)
        ->assertJsonPath('airport_transfer_id', $transfer->id)
        ->assertJsonPath('one_way_price', '25.00')
        ->assertJsonPath('return_price', '30.55');
});

test('transfer booking rechecks the Google region against the configured region', function () {
    config(['services.google_maps.api_key' => 'test-key']);
    $region = Region::factory()->create(['name' => 'Seminyak']);
    Http::preventStrayRequests();
    Http::fake([
        'places.googleapis.com/v1/places/seminyak-hotel-place' => Http::response([
            'displayName' => ['text' => 'Seminyak Guesthouse'],
            'formattedAddress' => 'Jalan Kayu Aya, Seminyak, Kuta, Badung Regency, Bali, Indonesia',
            'addressComponents' => [
                ['longText' => 'Seminyak', 'types' => ['administrative_area_level_4']],
                ['longText' => 'Bali', 'types' => ['administrative_area_level_1']],
                ['shortText' => 'ID', 'types' => ['country']],
            ],
            'location' => [
                'latitude' => -8.6913,
                'longitude' => 115.1681,
            ],
        ]),
    ]);

    $transfer = AirportTransfer::query()->create([
        'title' => 'Airport to Seminyak',
        'slug' => 'airport-to-seminyak-booking-area-match',
        'transfer_type' => AirportTransfer::TYPE_AIRPORT_PICKUP,
        'origin' => 'Ngurah Rai International Airport (DPS)',
        'destination_area' => 'Seminyak, Bali',
        'destination_region_id' => $region->id,
        'destination_place_id' => 'seminyak-area-place',
        'vehicle_type' => 'Toyota Avanza',
        'max_passengers' => 4,
        'max_luggage' => 2,
        'one_way_price' => 25.00,
        'return_price' => 30.55,
        'is_active' => true,
    ]);

    $this->post(route('transfer-bookings.store'), [
        'transfer_type' => AirportTransfer::TYPE_AIRPORT_PICKUP,
        'airport_transfer_id' => $transfer->id,
        'destination' => 'Jalan Kayu Aya, Seminyak, Kuta, Badung Regency, Bali, Indonesia',
        'destination_place_id' => 'seminyak-hotel-place',
        'customer_name' => 'Ayu Guest',
        'customer_email' => 'ayu@example.com',
        'customer_phone' => '+628123456789',
        'service_date' => now()->addDay()->toDateString(),
        'service_time' => '10:30',
        'journey_type' => 'one_way',
        'passengers' => 2,
    ])->assertRedirect(route('transfer-booking.confirmation'));

    $this->assertDatabaseHas('airport_transfer_bookings', [
        'airport_transfer_id' => $transfer->id,
        'destination' => 'Seminyak Guesthouse',
        'destination_place_id' => 'seminyak-hotel-place',
        'unit_price' => '25.00',
    ]);
});

test('transfer booking cannot use a route configured for a different transfer type', function () {
    $transfer = AirportTransfer::query()->create([
        'title' => 'Seminyak to Ubud',
        'slug' => 'wrong-type-route',
        'transfer_type' => AirportTransfer::TYPE_HOTEL_TO_HOTEL,
        'origin' => 'Seminyak Hotel',
        'origin_place_id' => 'origin-123',
        'destination_area' => 'Ubud Hotel',
        'destination_place_id' => 'place-123',
        'vehicle_type' => 'Toyota Avanza',
        'max_passengers' => 4,
        'max_luggage' => 2,
        'one_way_price' => 33.33,
        'return_price' => 55.55,
        'is_active' => true,
    ]);

    $this->post(route('transfer-bookings.store'), [
        'transfer_type' => AirportTransfer::TYPE_AIRPORT_PICKUP,
        'airport_transfer_id' => $transfer->id,
        'destination_place_id' => 'place-123',
        'customer_name' => 'Ayu Guest',
        'customer_email' => 'ayu@example.com',
        'customer_phone' => '+628123456789',
        'service_date' => now()->addDay()->toDateString(),
        'service_time' => '10:30',
        'journey_type' => 'one_way',
        'passengers' => 2,
    ])->assertSessionHasErrors('airport_transfer_id');

    $this->assertDatabaseCount('airport_transfer_bookings', 0);
});

test('public transfer location search returns Google Places suggestions', function () {
    config(['services.google_maps.api_key' => 'test-key']);
    Http::fake([
        'places.googleapis.com/v1/places:autocomplete' => Http::response([
            'suggestions' => [[
                'placePrediction' => [
                    'placeId' => 'place-123',
                    'text' => ['text' => 'Ubud Palace Hotel'],
                ],
            ]],
        ]),
    ]);

    $this->getJson(route('transfer-places.search', ['query' => 'Ubud']))
        ->assertOk()
        ->assertJsonPath('suggestions.0.place_id', 'place-123')
        ->assertJsonPath('suggestions.0.name', 'Ubud Palace Hotel');
});

test('transfer products cannot be submitted through the order checkout endpoint', function () {
    $transfer = AirportTransfer::query()->create([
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

    $this->post(route('orders.store', ['type' => 'transfer', 'slug' => $transfer->slug]))
        ->assertNotFound();

    $this->assertDatabaseCount('orders', 0);
    $this->assertDatabaseCount('airport_transfer_bookings', 0);
});

test('return transfer booking requires its return date and time', function () {
    $transfer = AirportTransfer::query()->create([
        'title' => 'Airport Pickup',
        'slug' => 'airport-pickup-ubud-return',
        'transfer_type' => AirportTransfer::TYPE_AIRPORT_PICKUP,
        'origin' => 'Ngurah Rai International Airport (DPS)',
        'destination_area' => 'Ubud',
        'destination_place_id' => 'place-123',
        'vehicle_type' => 'Toyota Avanza',
        'max_passengers' => 4,
        'max_luggage' => 2,
    ]);

    $this->post(route('transfer-bookings.store'), [
        'transfer_type' => AirportTransfer::TYPE_AIRPORT_PICKUP,
        'airport_transfer_id' => $transfer->id,
        'destination_place_id' => 'place-123',
        'customer_name' => 'Ayu Guest',
        'customer_email' => 'ayu@example.com',
        'customer_phone' => '+628123456789',
        'service_date' => now()->addDay()->toDateString(),
        'service_time' => '10:30',
        'journey_type' => 'return',
        'passengers' => 2,
    ])->assertSessionHasErrors(['return_date', 'return_time']);

    $this->assertDatabaseCount('airport_transfer_bookings', 0);
});
