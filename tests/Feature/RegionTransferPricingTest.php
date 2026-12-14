<?php

use App\Filament\Resources\AirportTransfers\Pages\CreateAirportTransfer;
use App\Filament\Resources\AirportTransfers\Pages\EditAirportTransfer;
use App\Models\AirportTransfer;
use App\Models\Region;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function fakeRegionPlace(string $id, array $components): void
{
    Http::fake([
        "places.googleapis.com/v1/places/{$id}" => Http::response([
            'displayName' => ['text' => 'Selected Hotel'],
            'formattedAddress' => 'Hotel address, Bali, Indonesia',
            'location' => ['latitude' => -8.69, 'longitude' => 115.16],
            'addressComponents' => [
                ...$components,
                ['longText' => 'Bali', 'types' => ['administrative_area_level_1']],
                ['shortText' => 'ID', 'types' => ['country']],
            ],
        ]),
    ]);
}

function createRegionTransfer(Region $region, string $slug, string $type = AirportTransfer::TYPE_AIRPORT_PICKUP): AirportTransfer
{
    return AirportTransfer::query()->create([
        'title' => $slug,
        'slug' => $slug,
        'transfer_type' => $type,
        'origin' => $type === AirportTransfer::TYPE_AIRPORT_PICKUP ? 'Airport' : $region->name,
        'destination_area' => $type === AirportTransfer::TYPE_AIRPORT_DROPOFF ? 'Airport' : $region->name,
        'origin_region_id' => $type === AirportTransfer::TYPE_AIRPORT_DROPOFF ? $region->id : null,
        'destination_region_id' => $type === AirportTransfer::TYPE_AIRPORT_PICKUP ? $region->id : null,
        'vehicle_type' => 'Avanza',
        'one_way_price' => 25,
        'return_price' => 40,
        'is_active' => true,
    ]);
}

test('admin configures a transfer using a region instead of a Google location', function () {
    $this->actingAs(User::factory()->create());
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $region = Region::factory()->create(['name' => 'Seminyak']);

    Livewire::test(CreateAirportTransfer::class)
        ->fillForm([
            'title' => 'Airport to Seminyak',
            'slug' => 'airport-seminyak',
            'transfer_type' => AirportTransfer::TYPE_AIRPORT_PICKUP,
            'destination_region_id' => $region->id,
            'vehicle_type' => 'Avanza',
            'max_passengers' => 4,
            'max_luggage' => 2,
            'one_way_price' => 25,
            'return_price' => 40,
            'is_active' => true,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $this->assertDatabaseHas('airport_transfers', [
        'slug' => 'airport-seminyak',
        'destination_region_id' => $region->id,
        'destination_area' => 'Seminyak',
        'destination_place_id' => null,
    ]);

    $transfer = AirportTransfer::query()->where('slug', 'airport-seminyak')->firstOrFail();
    $otherRegion = Region::factory()->create(['name' => 'Ubud']);
    Livewire::test(EditAirportTransfer::class, ['record' => $transfer->id])
        ->fillForm(['destination_region_id' => $otherRegion->id])
        ->call('save')
        ->assertHasNoFormErrors();
    expect($transfer->fresh()->destination_region_id)->toBe($otherRegion->id)
        ->and($transfer->fresh()->destination_area)->toBe('Ubud');
});

test('region pricing uses the most specific Google address component', function () {
    config(['services.google_maps.api_key' => 'test-key']);
    $kuta = Region::factory()->create(['name' => 'Kuta']);
    $seminyak = Region::factory()->create(['name' => 'Seminyak']);
    createRegionTransfer($kuta, 'airport-kuta');
    $transfer = createRegionTransfer($seminyak, 'airport-seminyak');
    fakeRegionPlace('hotel', [
        ['longText' => 'Kuta', 'types' => ['administrative_area_level_3']],
        ['longText' => 'Seminyak', 'types' => ['administrative_area_level_4']],
    ]);

    $this->getJson(route('transfer-route-price', [
        'transfer_type' => AirportTransfer::TYPE_AIRPORT_PICKUP,
        'destination_place_id' => 'hotel',
    ]))->assertOk()
        ->assertJsonPath('matched', true)
        ->assertJsonPath('airport_transfer_id', $transfer->id)
        ->assertJsonPath('destination_region', 'Seminyak')
        ->assertJsonPath('one_way_price', '25.00');
});

test('Kerobokan Kelod resolves to the Kerobokan fare and booking', function () {
    config(['services.google_maps.api_key' => 'test-key']);
    Http::preventStrayRequests();
    $region = Region::factory()->create(['name' => 'Kerobokan']);
    $transfer = createRegionTransfer($region, 'airport-kerobokan');
    fakeRegionPlace('awandari', [
        ['longText' => 'Kerobokan Kelod', 'types' => ['administrative_area_level_4']],
        ['longText' => 'Kuta Utara', 'types' => ['administrative_area_level_3']],
    ]);

    $this->getJson(route('transfer-route-price', [
        'transfer_type' => AirportTransfer::TYPE_AIRPORT_PICKUP,
        'destination_place_id' => 'awandari',
    ]))->assertOk()
        ->assertJsonPath('matched', true)
        ->assertJsonPath('destination_region', 'Kerobokan')
        ->assertJsonPath('airport_transfer_id', $transfer->id);

    $this->post(route('transfer-bookings.store'), [
        'transfer_type' => AirportTransfer::TYPE_AIRPORT_PICKUP,
        'airport_transfer_id' => $transfer->id,
        'destination_place_id' => 'awandari',
        'customer_name' => 'Guest',
        'customer_email' => 'guest@example.com',
        'customer_phone' => '12345678',
        'service_date' => now()->addDay()->toDateString(),
        'service_time' => '10:30',
        'journey_type' => 'one_way',
        'passengers' => 2,
    ])->assertRedirect(route('transfer-booking.confirmation'));

    $this->assertDatabaseHas('airport_transfer_bookings', [
        'airport_transfer_id' => $transfer->id,
        'unit_price' => '25.00',
    ]);
});

test('an exact Kerobokan Kelod region takes precedence over the Kerobokan alias', function () {
    config(['services.google_maps.api_key' => 'test-key']);
    Http::preventStrayRequests();
    $kerobokan = Region::factory()->create(['name' => 'Kerobokan']);
    $kelod = Region::factory()->create(['name' => 'Kerobokan Kelod']);
    createRegionTransfer($kerobokan, 'airport-kerobokan');
    $transfer = createRegionTransfer($kelod, 'airport-kerobokan-kelod');
    fakeRegionPlace('awandari', [
        ['longText' => 'Kerobokan Kelod', 'types' => ['administrative_area_level_4']],
    ]);

    $this->getJson(route('transfer-route-price', [
        'transfer_type' => AirportTransfer::TYPE_AIRPORT_PICKUP,
        'destination_place_id' => 'awandari',
    ]))->assertOk()
        ->assertJsonPath('airport_transfer_id', $transfer->id);
});

test('the Kerobokan alias does not hide another matching region at the same level', function () {
    config(['services.google_maps.api_key' => 'test-key']);
    Http::preventStrayRequests();
    $kerobokan = Region::factory()->create(['name' => 'Kerobokan']);
    Region::factory()->create(['name' => 'Legian']);
    createRegionTransfer($kerobokan, 'airport-kerobokan');
    fakeRegionPlace('ambiguous', [
        ['longText' => 'Kerobokan Kelod', 'types' => ['administrative_area_level_4']],
        ['longText' => 'Legian', 'types' => ['administrative_area_level_4']],
    ]);

    $this->getJson(route('transfer-route-price', [
        'transfer_type' => AirportTransfer::TYPE_AIRPORT_PICKUP,
        'destination_place_id' => 'ambiguous',
    ]))->assertOk()->assertJsonPath('matched', false);
});

test('unknown or ambiguous regions and duplicate fares never produce a price', function () {
    config(['services.google_maps.api_key' => 'test-key']);
    $seminyak = Region::factory()->create(['name' => 'Seminyak']);
    Region::factory()->create(['name' => 'Legian']);
    $transfer = createRegionTransfer($seminyak, 'airport-seminyak');
    $transfer->update(['destination_place_id' => 'hotel']);

    fakeRegionPlace('hotel', []);
    $query = ['transfer_type' => AirportTransfer::TYPE_AIRPORT_PICKUP, 'destination_place_id' => 'hotel'];
    $this->getJson(route('transfer-route-price', $query))->assertOk()->assertJsonPath('matched', false);

    fakeRegionPlace('hotel', [
        ['longText' => 'Seminyak', 'types' => ['administrative_area_level_4']],
        ['longText' => 'Legian', 'types' => ['administrative_area_level_4']],
    ]);
    $this->getJson(route('transfer-route-price', $query))->assertOk()->assertJsonPath('matched', false);

    fakeRegionPlace('hotel', [['longText' => 'Seminyak', 'types' => ['administrative_area_level_4']]]);
    createRegionTransfer($seminyak, 'duplicate-seminyak');
    $this->getJson(route('transfer-route-price', $query))->assertOk()->assertJsonPath('matched', false);
});

test('locations outside Bali are not matched even when their region name is the same', function () {
    config(['services.google_maps.api_key' => 'test-key']);
    $region = Region::factory()->create(['name' => 'Kuta']);
    createRegionTransfer($region, 'airport-kuta');
    Http::fake([
        'places.googleapis.com/v1/places/lombok' => Http::response([
            'displayName' => ['text' => 'Kuta Lombok'],
            'location' => ['latitude' => -8.89, 'longitude' => 116.27],
            'addressComponents' => [
                ['longText' => 'Kuta', 'types' => ['administrative_area_level_4']],
                ['longText' => 'West Nusa Tenggara', 'types' => ['administrative_area_level_1']],
                ['shortText' => 'ID', 'types' => ['country']],
            ],
        ]),
    ]);

    $this->getJson(route('transfer-route-price', [
        'transfer_type' => AirportTransfer::TYPE_AIRPORT_PICKUP,
        'destination_place_id' => 'lombok',
    ]))->assertOk()
        ->assertJsonPath('matched', false)
        ->assertJsonPath('message', 'No active fare matches the selected area. Please contact our team.');
});

test('a region with slash-separated names matches either administrative name', function () {
    config(['services.google_maps.api_key' => 'test-key']);
    $region = Region::factory()->create(['name' => 'Uluwatu / Pecatu']);
    $transfer = createRegionTransfer($region, 'airport-uluwatu');
    fakeRegionPlace('hotel', [['longText' => 'Pecatu', 'types' => ['administrative_area_level_4']]]);

    $this->getJson(route('transfer-route-price', [
        'transfer_type' => AirportTransfer::TYPE_AIRPORT_PICKUP,
        'destination_place_id' => 'hotel',
    ]))->assertOk()->assertJsonPath('airport_transfer_id', $transfer->id);
});

test('existing exact region names are linked during migration without changing unmatched locations', function () {
    $region = Region::factory()->create(['name' => 'Seminyak']);
    $matched = createRegionTransfer($region, 'matching-old-transfer');
    $unmatched = createRegionTransfer($region, 'unmatched-old-transfer');
    $migration = require database_path('migrations/2026_12_13_212049_add_regions_to_airport_transfers_table.php');
    $migration->down();
    DB::table('airport_transfers')->where('id', $matched->id)->update(['destination_area' => ' seminyak ']);
    DB::table('airport_transfers')->where('id', $unmatched->id)->update(['destination_area' => 'Other Hotel']);
    $migration->up();

    expect($matched->fresh()->destination_region_id)->toBe($region->id)
        ->and($unmatched->fresh()->destination_region_id)->toBeNull()
        ->and($unmatched->fresh()->destination_area)->toBe('Other Hotel');
});

test('booking rechecks the region and refuses a different submitted fare', function () {
    config(['services.google_maps.api_key' => 'test-key']);
    $seminyak = Region::factory()->create(['name' => 'Seminyak']);
    $ubud = Region::factory()->create(['name' => 'Ubud']);
    $correct = createRegionTransfer($seminyak, 'airport-seminyak');
    $wrong = createRegionTransfer($ubud, 'airport-ubud');
    fakeRegionPlace('hotel', [['longText' => 'Seminyak', 'types' => ['administrative_area_level_4']]]);
    $data = [
        'transfer_type' => AirportTransfer::TYPE_AIRPORT_PICKUP,
        'airport_transfer_id' => $wrong->id,
        'destination_place_id' => 'hotel',
        'customer_name' => 'Ayu Guest',
        'customer_email' => 'ayu@example.com',
        'customer_phone' => '+628123456789',
        'service_date' => now()->addDay()->toDateString(),
        'service_time' => '10:30',
        'journey_type' => 'return',
        'return_date' => now()->addDays(2)->toDateString(),
        'return_time' => '16:00',
        'passengers' => 2,
    ];

    $this->post(route('transfer-bookings.store'), $data)->assertSessionHasErrors('airport_transfer_id');
    $this->assertDatabaseCount('airport_transfer_bookings', 0);

    $this->post(route('transfer-bookings.store'), array_replace($data, ['airport_transfer_id' => $correct->id]))
        ->assertRedirect(route('transfer-booking.confirmation'));
    $this->assertDatabaseHas('airport_transfer_bookings', [
        'airport_transfer_id' => $correct->id,
        'destination' => 'Selected Hotel',
        'unit_price' => '40.00',
    ]);
});

test('admin can configure passenger fares but cannot save overlapping or reversed ranges', function () {
    $this->actingAs(User::factory()->create());
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $region = Region::factory()->create();
    $form = [
        'title' => 'Airport transfer',
        'slug' => 'passenger-fares',
        'transfer_type' => AirportTransfer::TYPE_AIRPORT_PICKUP,
        'destination_region_id' => $region->id,
        'vehicle_type' => 'Avanza',
        'max_passengers' => 4,
        'max_luggage' => 2,
        'one_way_price' => 25,
        'return_price' => 40,
        'is_active' => true,
        'passenger_rates' => [
            ['min_passengers' => 4, 'max_passengers' => 6, 'one_way_price' => 50, 'return_price' => 90],
        ],
    ];

    Livewire::test(CreateAirportTransfer::class)->fillForm($form)->call('create')
        ->assertHasFormErrors(['passenger_rates']);

    $form['passenger_rates'][0]['min_passengers'] = 7;
    Livewire::test(CreateAirportTransfer::class)->fillForm($form)->call('create')
        ->assertHasFormErrors(['passenger_rates']);

    $form['passenger_rates'][0]['min_passengers'] = 5;
    $form['passenger_rates'][] = ['min_passengers' => 6, 'max_passengers' => 8, 'one_way_price' => 60, 'return_price' => 100];
    Livewire::test(CreateAirportTransfer::class)->fillForm($form)->call('create')
        ->assertHasFormErrors(['passenger_rates']);

    $form['passenger_rates'][1]['min_passengers'] = 7;
    $form['passenger_rates'][1]['return_price'] = null;
    Livewire::test(CreateAirportTransfer::class)->fillForm($form)->call('create')
        ->assertHasFormErrors();

    $form['passenger_rates'][1]['return_price'] = 100;
    Livewire::test(CreateAirportTransfer::class)->fillForm($form)->call('create')
        ->assertHasNoFormErrors();
    expect(AirportTransfer::query()->where('slug', 'passenger-fares')->firstOrFail()->passenger_rates)->toHaveCount(2);
});

test('passenger fares quote configured boundaries and refuse gaps or ambiguous rates', function () {
    config(['services.google_maps.api_key' => 'test-key']);
    Http::preventStrayRequests();
    $region = Region::factory()->create(['name' => 'Seminyak']);
    $transfer = createRegionTransfer($region, 'passenger-pricing');
    fakeRegionPlace('hotel', [['longText' => 'Seminyak', 'types' => ['administrative_area_level_4']]]);
    $query = ['transfer_type' => AirportTransfer::TYPE_AIRPORT_PICKUP, 'destination_place_id' => 'hotel'];

    $this->getJson(route('transfer-route-price', $query + ['passengers' => 4]))
        ->assertJsonPath('one_way_price', '25.00')->assertJsonPath('return_price', '40.00');
    $this->getJson(route('transfer-route-price', $query + ['passengers' => 5]))
        ->assertJsonPath('matched', false);

    $transfer->update(['passenger_rates' => [
        ['min_passengers' => 5, 'max_passengers' => 6, 'one_way_price' => '50.00', 'return_price' => '90.00'],
        ['min_passengers' => 8, 'max_passengers' => 10, 'one_way_price' => '80.00', 'return_price' => '140.00'],
    ]]);
    foreach ([5, 6] as $passengers) {
        $this->getJson(route('transfer-route-price', $query + ['passengers' => $passengers]))
            ->assertJsonPath('one_way_price', '50.00')->assertJsonPath('return_price', '90.00');
    }
    foreach ([7, 11] as $passengers) {
        $this->getJson(route('transfer-route-price', $query + ['passengers' => $passengers]))
            ->assertJsonPath('matched', false)
            ->assertJsonPath('message', 'No fare is configured for this number of passengers. Please contact our team.');
    }
    $this->getJson(route('transfer-route-price', $query + ['passengers' => 0]))->assertUnprocessable();
    $transfer->update(['passenger_rates' => [
        ['min_passengers' => 4, 'max_passengers' => 6, 'one_way_price' => '50.00', 'return_price' => '90.00'],
        ['min_passengers' => 5, 'max_passengers' => 7, 'one_way_price' => '60.00', 'return_price' => '100.00'],
    ]]);
    foreach ([4, 5] as $passengers) {
        $this->getJson(route('transfer-route-price', $query + ['passengers' => $passengers]))
            ->assertJsonPath('matched', false);
    }

    $transfer->update(['passenger_rates' => [
        ['min_passengers' => 5, 'max_passengers' => 6, 'one_way_price' => '-1.00', 'return_price' => '90.00'],
    ]]);
    $this->getJson(route('transfer-route-price', $query + ['passengers' => 5]))
        ->assertJsonPath('matched', false);
});

test('booking uses the server passenger fare for each journey and rejects an unsupported count', function () {
    config(['services.google_maps.api_key' => 'test-key']);
    Http::preventStrayRequests();
    $region = Region::factory()->create(['name' => 'Seminyak']);
    $transfer = createRegionTransfer($region, 'passenger-booking');
    $transfer->update(['passenger_rates' => [
        ['min_passengers' => 5, 'max_passengers' => 6, 'one_way_price' => '50.00', 'return_price' => '90.00'],
    ]]);
    fakeRegionPlace('hotel', [['longText' => 'Seminyak', 'types' => ['administrative_area_level_4']]]);
    $data = [
        'transfer_type' => AirportTransfer::TYPE_AIRPORT_PICKUP,
        'airport_transfer_id' => $transfer->id,
        'destination_place_id' => 'hotel',
        'customer_name' => 'Guest',
        'customer_email' => 'guest@example.com',
        'customer_phone' => '12345678',
        'service_date' => now()->addDay()->toDateString(),
        'service_time' => '10:30',
        'journey_type' => 'one_way',
        'passengers' => 5,
        'unit_price' => 1,
    ];

    $this->post(route('transfer-bookings.store'), array_replace($data, ['passengers' => 7]))
        ->assertSessionHasErrors('passengers');
    $this->assertDatabaseCount('airport_transfer_bookings', 0);

    $this->post(route('transfer-bookings.store'), $data)->assertRedirect(route('transfer-booking.confirmation'));
    $this->post(route('transfer-bookings.store'), array_replace($data, [
        'journey_type' => 'return',
        'return_date' => now()->addDays(2)->toDateString(),
        'return_time' => '16:00',
        'passengers' => 6,
    ]))->assertRedirect(route('transfer-booking.confirmation'));
    $this->assertDatabaseHas('airport_transfer_bookings', ['passengers' => 5, 'unit_price' => '50.00']);
    $this->assertDatabaseHas('airport_transfer_bookings', ['passengers' => 6, 'unit_price' => '90.00']);
});
