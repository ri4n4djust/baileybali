<?php

use App\Filament\Resources\AirportTransfers\Schemas\AirportTransferForm;
use App\Models\AirportTransfer;
use App\Services\GooglePlaces;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Rankbeam\Seo\Traits\HasSEO;

test('Google Places autocomplete returns place names indexed by place ID', function () {
    config(['services.google_maps.api_key' => 'test-key']);

    Http::fake([
        'places.googleapis.com/v1/places:autocomplete' => Http::response([
            'suggestions' => [
                [
                    'placePrediction' => [
                        'placeId' => 'place-123',
                        'text' => ['text' => 'Ubud, Bali, Indonesia'],
                    ],
                ],
            ],
        ]),
    ]);

    $results = app(GooglePlaces::class)->search('Ubud');

    expect($results)->toBe([
        'place-123' => 'Ubud, Bali, Indonesia',
    ]);

    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://places.googleapis.com/v1/places:autocomplete'
        && $request->hasHeader('X-Goog-Api-Key', 'test-key')
        && $request->data()['input'] === 'Ubud');
});

test('Google Places retrieves the current place name from its place ID', function () {
    config(['services.google_maps.api_key' => 'test-key']);

    Http::fake([
        'places.googleapis.com/v1/places/place-123' => Http::response([
            'displayName' => ['text' => 'Ubud Palace'],
        ]),
    ]);

    expect(app(GooglePlaces::class)->getPlaceName('place-123'))->toBe('Ubud Palace');

    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://places.googleapis.com/v1/places/place-123'
        && $request->hasHeader('X-Goog-Api-Key', 'test-key')
        && $request->hasHeader('X-Goog-FieldMask', 'displayName.text'));
});

test('Google Places returns the saved place name and coordinates', function () {
    config(['services.google_maps.api_key' => 'test-key']);

    Http::fake([
        'places.googleapis.com/v1/places/place-123' => Http::response([
            'displayName' => ['text' => 'Ubud Palace'],
            'formattedAddress' => 'Ubud Palace, Ubud, Gianyar, Bali, Indonesia',
            'addressComponents' => [
                ['longText' => 'Ubud', 'types' => ['administrative_area_level_3']],
            ],
            'location' => [
                'latitude' => -8.5069,
                'longitude' => 115.2625,
            ],
        ]),
    ]);

    expect(app(GooglePlaces::class)->getPlaceDetails('place-123'))->toBe([
        'name' => 'Ubud Palace',
        'formatted_address' => 'Ubud Palace, Ubud, Gianyar, Bali, Indonesia',
        'latitude' => -8.5069,
        'longitude' => 115.2625,
        'address_components' => [
            ['longText' => 'Ubud', 'types' => ['administrative_area_level_3']],
        ],
    ]);

    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://places.googleapis.com/v1/places/place-123'
        && $request->hasHeader('X-Goog-FieldMask', 'displayName.text,formattedAddress,location.latitude,location.longitude,addressComponents'));
});

test('Google Places reports when its API key is missing', function () {
    config(['services.google_maps.api_key' => null]);

    expect(fn () => app(GooglePlaces::class)->search('Ubud'))
        ->toThrow(LogicException::class, 'Set GOOGLE_MAPS_API_KEY to use Google Places.');
});

test('transfer form builds SEO editors and its model supports SEO metadata', function () {
    $components = AirportTransferForm::configure(Schema::make())->getComponents(withHidden: true);

    expect(collect($components)->filter(fn ($component): bool => $component instanceof Section))->toHaveCount(3)
        ->and(class_uses_recursive(AirportTransfer::class))->toContain(HasSEO::class);
});
