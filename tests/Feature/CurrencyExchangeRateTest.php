<?php

use App\Filament\Resources\CurrencyExchangeRates\Pages\EditCurrencyExchangeRate;
use App\Models\AirportTransfer;
use App\Models\CurrencyExchangeRate;
use App\Models\Daytrip;
use App\Models\User;
use App\Services\CurrencyConverter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('storefront price markup supports USD and rounds IDR up to the next thousand', function () {
    Daytrip::query()->create([
        'title' => 'Ubud Culture Daytrip',
        'slug' => 'ubud-culture-daytrip',
        'price' => '25.01',
        'is_active' => true,
    ]);

    $this->get(route('catalog.index'))
        ->assertOk()
        ->assertSee('data-usd-idr-rate="18000"', false)
        ->assertSee('data-price-usd="25.01"', false)
        ->assertSee('IDR 451,000')
        ->assertSee('data-currency-rates=', false)
        ->assertSee('data-currency-switch', false)
        ->assertSee('<option value="USD">USD</option>', false)
        ->assertSee('<option value="AUD">AUD</option>', false)
        ->assertSee('<option value="SGD">SGD</option>', false);
});

test('currency converter uses the editable USD to IDR exchange rate', function () {
    $exchangeRate = CurrencyExchangeRate::query()
        ->where(CurrencyExchangeRate::USD_TO_IDR)
        ->firstOrFail();
    $converter = app(CurrencyConverter::class);
    $rates = $converter->rates();

    expect($converter->toIdr('25.00'))->toBe(450000)
        ->and($converter->toIdr('25.01'))->toBe(451000);

    expect($rates['IDR'])->toBe(18000)
        ->and($rates['AUD'])->toBe(1.5)
        ->and($rates['SGD'])->toBe(1.3);

    $exchangeRate->update(['rate' => 19000]);

    expect($converter->toIdr('1.00'))->toBe(19000);
});

test('existing IDR transfer prices migrate to USD while keeping their rounded IDR fares', function () {
    $transfer = AirportTransfer::query()->create([
        'title' => 'Airport to Seminyak',
        'slug' => 'airport-to-seminyak',
        'transfer_type' => AirportTransfer::TYPE_AIRPORT_PICKUP,
        'origin' => 'Ngurah Rai International Airport (DPS)',
        'destination_area' => 'Seminyak',
        'vehicle_type' => 'Toyota Avanza',
        'max_passengers' => 4,
        'max_luggage' => 2,
        'one_way_price' => 350000,
        'return_price' => 550000,
        'is_active' => true,
    ]);

    $migration = require database_path('migrations/2026_11_25_082140_convert_existing_prices_to_usd.php');
    $migration->up();

    expect($transfer->fresh()->one_way_price)->toBe('19.44')
        ->and($transfer->fresh()->return_price)->toBe('30.55')
        ->and(app(CurrencyConverter::class)->toIdr('19.44'))->toBe(350000)
        ->and(app(CurrencyConverter::class)->toIdr('30.55'))->toBe(550000);
});

test('admin can update the USD to IDR exchange rate', function () {
    $exchangeRate = CurrencyExchangeRate::query()
        ->where(CurrencyExchangeRate::USD_TO_IDR)
        ->firstOrFail();

    $this->actingAs(User::factory()->create());

    Livewire::test(EditCurrencyExchangeRate::class, ['record' => $exchangeRate->getKey()])
        ->fillForm(['rate' => 19000])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($exchangeRate->fresh()->rate)->toBe('19000.000000');
});

test('admin can update the USD to AUD exchange rate', function () {
    $exchangeRate = CurrencyExchangeRate::query()
        ->where(CurrencyExchangeRate::USD_TO_AUD)
        ->firstOrFail();

    $this->actingAs(User::factory()->create());

    Livewire::test(EditCurrencyExchangeRate::class, ['record' => $exchangeRate->getKey()])
        ->fillForm(['rate' => 1.55])
        ->call('save')
        ->assertHasNoFormErrors();

    expect((float) $exchangeRate->fresh()->rate)->toBe(1.55);
});
