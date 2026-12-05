<?php

namespace App\Filament\Resources\AirportTransfers\Schemas;

use App\Models\AirportTransfer;
use App\Services\GooglePlaces;
use App\Support\MediaUrl;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;
use Rankbeam\Seo\Filament\Forms\SEOFields;
use Rankbeam\Seo\Filament\Forms\SEOSchemaFields;

class AirportTransferForm
{
    private const AIRPORT_DESTINATION = '__airport__';

    private const AIRPORT_DESTINATION_LABEL = 'Ngurah Rai International Airport (DPS)';

    private const AIRPORT_LATITUDE = -8.7482;

    private const AIRPORT_LONGITUDE = 115.1675;

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Transfer Details')
                    ->schema([
                        TextInput::make('title')
                            ->label('Service Name')
                            ->required()
                            ->maxLength(255)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (Get $get, Set $set, ?string $old, ?string $state): void {
                                if (($get('slug') ?? '') !== Str::slug($old)) {
                                    return;
                                }

                                $set('slug', Str::slug($state ?? ''));
                            }),
                        TextInput::make('slug')
                            ->label('Slug')
                            ->required()
                            ->maxLength(255)
                            ->alphaDash()
                            ->unique(ignoreRecord: true),
                        Select::make('transfer_type')
                            ->label('Transfer Type')
                            ->options(AirportTransfer::transferTypeOptions())
                            ->default(AirportTransfer::TYPE_AIRPORT_PICKUP)
                            ->required()
                            ->live()
                            ->afterStateUpdated(function (Set $set, ?string $state): void {
                                $set('origin_hotel_id', null);
                                $set('destination_hotel_id', null);
                                $set('origin_place_id', null);
                                $set('destination_place_id', null);
                                $set('origin_place_selection', null);
                                $set('destination_place_selection', null);
                                $set('origin_latitude', null);
                                $set('origin_longitude', null);
                                $set('destination_latitude', null);
                                $set('destination_longitude', null);
                                $set(
                                    'origin',
                                    $state === AirportTransfer::TYPE_AIRPORT_PICKUP
                                        ? self::AIRPORT_DESTINATION_LABEL
                                        : '',
                                );
                                $set(
                                    'destination_area',
                                    $state === AirportTransfer::TYPE_AIRPORT_DROPOFF
                                        ? self::AIRPORT_DESTINATION_LABEL
                                        : '',
                                );
                                if ($state === AirportTransfer::TYPE_AIRPORT_PICKUP) {
                                    $set('origin_latitude', self::AIRPORT_LATITUDE);
                                    $set('origin_longitude', self::AIRPORT_LONGITUDE);
                                }

                                if ($state === AirportTransfer::TYPE_AIRPORT_DROPOFF) {
                                    $set('destination_place_selection', self::AIRPORT_DESTINATION);
                                    $set('destination_latitude', self::AIRPORT_LATITUDE);
                                    $set('destination_longitude', self::AIRPORT_LONGITUDE);
                                }
                            }),
                        TextInput::make('origin')
                            ->label('Airport of Origin')
                            ->placeholder('e.g. Ngurah Rai International Airport (DPS)')
                            ->default(self::AIRPORT_DESTINATION_LABEL)
                            ->visible(fn (Get $get): bool => $get('transfer_type') === AirportTransfer::TYPE_AIRPORT_PICKUP)
                            ->required(fn (Get $get): bool => $get('transfer_type') === AirportTransfer::TYPE_AIRPORT_PICKUP)
                            ->dehydrated(fn (Get $get): bool => in_array($get('transfer_type'), [
                                AirportTransfer::TYPE_AIRPORT_PICKUP,
                                AirportTransfer::TYPE_AIRPORT_DROPOFF,
                                AirportTransfer::TYPE_HOTEL_TO_HOTEL,
                            ], true))
                            ->dehydratedWhenHidden(),
                        TextInput::make('origin_place_id')
                            ->hidden()
                            ->dehydrated()
                            ->dehydratedWhenHidden(),
                        TextInput::make('origin_latitude')
                            ->hidden()
                            ->dehydrated()
                            ->dehydratedWhenHidden()
                            ->default(fn (Get $get): ?float => $get('transfer_type') === AirportTransfer::TYPE_AIRPORT_PICKUP
                                ? self::AIRPORT_LATITUDE
                                : null),
                        TextInput::make('origin_longitude')
                            ->hidden()
                            ->dehydrated()
                            ->dehydratedWhenHidden()
                            ->default(fn (Get $get): ?float => $get('transfer_type') === AirportTransfer::TYPE_AIRPORT_PICKUP
                                ? self::AIRPORT_LONGITUDE
                                : null),
                        Select::make('origin_place_selection')
                            ->label(fn (Get $get): string => $get('transfer_type') === AirportTransfer::TYPE_HOTEL_TO_HOTEL
                                ? 'Hotel / pickup location'
                                : 'Pickup location')
                            ->placeholder('Search for a hotel or area')
                            ->searchable()
                            ->searchDebounce(750)
                            ->optionsLimit(10)
                            ->searchPrompt('Type at least 3 characters to search Google Maps.')
                            ->noSearchResultsMessage('No locations found. Check the spelling and Google Places configuration.')
                            ->getSearchResultsUsing(fn (string $search): array => self::locationSearchResults($search))
                            ->getOptionLabelUsing(fn (?string $value, Get $get): ?string => self::placeLabel(
                                $value,
                                $get('origin_place_id'),
                                $get('origin'),
                            ))
                            ->afterStateHydrated(function (Get $get, Set $set): void {
                                if (! in_array($get('transfer_type'), [
                                    AirportTransfer::TYPE_AIRPORT_DROPOFF,
                                    AirportTransfer::TYPE_HOTEL_TO_HOTEL,
                                ], true)) {
                                    return;
                                }

                                if (filled($get('origin_place_id'))) {
                                    self::hydratePlaceDetails(
                                        $get,
                                        $set,
                                        'origin_place_id',
                                        'origin',
                                        'origin_latitude',
                                        'origin_longitude',
                                        'origin_place_selection',
                                    );

                                    return;
                                }

                            })
                            ->afterStateUpdated(function (Set $set, ?string $state): void {
                                if (blank($state)) {
                                    $set('origin_place_id', null);
                                    $set('origin', '');
                                    $set('origin_latitude', null);
                                    $set('origin_longitude', null);
                                    $set('origin_hotel_id', null);

                                    return;
                                }

                                $place = app(GooglePlaces::class)->getPlaceDetails($state);
                                $set('origin_place_id', $state);
                                $set('origin', $place['name']);
                                $set('origin_latitude', $place['latitude']);
                                $set('origin_longitude', $place['longitude']);
                                $set('origin_hotel_id', null);
                            })
                            ->helperText(fn (): string => self::googlePlacesHelperText())
                            ->visible(fn (Get $get): bool => in_array($get('transfer_type'), [
                                AirportTransfer::TYPE_AIRPORT_DROPOFF,
                                AirportTransfer::TYPE_HOTEL_TO_HOTEL,
                            ], true))
                            ->required(fn (Get $get): bool => in_array($get('transfer_type'), [
                                AirportTransfer::TYPE_AIRPORT_DROPOFF,
                                AirportTransfer::TYPE_HOTEL_TO_HOTEL,
                            ], true))
                            ->dehydrated(false),
                        TextInput::make('destination_place_id')
                            ->hidden()
                            ->dehydrated()
                            ->dehydratedWhenHidden(),
                        TextInput::make('destination_latitude')
                            ->hidden()
                            ->dehydrated()
                            ->dehydratedWhenHidden(),
                        TextInput::make('destination_longitude')
                            ->hidden()
                            ->dehydrated()
                            ->dehydratedWhenHidden(),
                        TextInput::make('destination_area')
                            ->hidden()
                            ->required(fn (Get $get): bool => in_array($get('transfer_type'), [
                                AirportTransfer::TYPE_AIRPORT_PICKUP,
                                AirportTransfer::TYPE_AIRPORT_DROPOFF,
                                AirportTransfer::TYPE_HOTEL_TO_HOTEL,
                            ], true))
                            ->dehydrated(fn (Get $get): bool => in_array($get('transfer_type'), [
                                AirportTransfer::TYPE_AIRPORT_PICKUP,
                                AirportTransfer::TYPE_AIRPORT_DROPOFF,
                                AirportTransfer::TYPE_HOTEL_TO_HOTEL,
                            ], true))
                            ->dehydratedWhenHidden(),
                        Select::make('destination_place_selection')
                            ->label(fn (Get $get): string => $get('transfer_type') === AirportTransfer::TYPE_AIRPORT_PICKUP
                                ? 'Destination location'
                                : ($get('transfer_type') === AirportTransfer::TYPE_HOTEL_TO_HOTEL
                                    ? 'Hotel / drop-off location'
                                    : 'Destination airport'))
                            ->placeholder('Search for a hotel or area')
                            ->options(fn (Get $get): array => $get('transfer_type') === AirportTransfer::TYPE_AIRPORT_DROPOFF
                                ? [self::AIRPORT_DESTINATION => self::AIRPORT_DESTINATION_LABEL]
                                : [])
                            ->searchable()
                            ->searchDebounce(750)
                            ->optionsLimit(10)
                            ->searchPrompt('Type at least 3 characters to search Google Maps.')
                            ->noSearchResultsMessage('No locations found. Check the spelling and Google Places configuration.')
                            ->getSearchResultsUsing(function (Get $get, string $search): array {
                                if ($get('transfer_type') === AirportTransfer::TYPE_AIRPORT_DROPOFF) {
                                    return [self::AIRPORT_DESTINATION => self::AIRPORT_DESTINATION_LABEL];
                                }

                                return self::locationSearchResults($search);
                            })
                            ->getOptionLabelUsing(function (?string $value, Get $get): ?string {
                                if (blank($value)) {
                                    return null;
                                }

                                if ($value === self::AIRPORT_DESTINATION) {
                                    return self::AIRPORT_DESTINATION_LABEL;
                                }

                                return self::placeLabel($value, $get('destination_place_id'), $get('destination_area'));
                            })
                            ->afterStateHydrated(function (Get $get, Set $set): void {
                                if (! in_array($get('transfer_type'), [
                                    AirportTransfer::TYPE_AIRPORT_PICKUP,
                                    AirportTransfer::TYPE_AIRPORT_DROPOFF,
                                    AirportTransfer::TYPE_HOTEL_TO_HOTEL,
                                ], true)) {
                                    return;
                                }

                                if (filled($get('destination_place_id'))) {
                                    self::hydratePlaceDetails(
                                        $get,
                                        $set,
                                        'destination_place_id',
                                        'destination_area',
                                        'destination_latitude',
                                        'destination_longitude',
                                        'destination_place_selection',
                                    );

                                    return;
                                }

                                if ($get('transfer_type') === AirportTransfer::TYPE_AIRPORT_DROPOFF
                                    && in_array($get('destination_area'), [
                                        self::AIRPORT_DESTINATION,
                                        self::AIRPORT_DESTINATION_LABEL,
                                        null,
                                        '',
                                    ], true)) {
                                    $set('destination_place_selection', self::AIRPORT_DESTINATION);

                                    return;
                                }

                            })
                            ->afterStateUpdated(function (Set $set, ?string $state): void {
                                if ($state === self::AIRPORT_DESTINATION) {
                                    $set('destination_place_id', null);
                                    $set('destination_area', self::AIRPORT_DESTINATION_LABEL);
                                    $set('destination_latitude', self::AIRPORT_LATITUDE);
                                    $set('destination_longitude', self::AIRPORT_LONGITUDE);
                                    $set('destination_hotel_id', null);

                                    return;
                                }

                                if (blank($state)) {
                                    $set('destination_place_id', null);
                                    $set('destination_area', '');
                                    $set('destination_latitude', null);
                                    $set('destination_longitude', null);
                                    $set('destination_hotel_id', null);

                                    return;
                                }

                                $place = app(GooglePlaces::class)->getPlaceDetails($state);
                                $set('destination_place_id', $state);
                                $set('destination_area', $place['name']);
                                $set('destination_latitude', $place['latitude']);
                                $set('destination_longitude', $place['longitude']);
                                $set('destination_hotel_id', null);
                            })
                            ->helperText(fn (): string => self::googlePlacesHelperText())
                            ->visible(fn (Get $get): bool => in_array($get('transfer_type'), [
                                AirportTransfer::TYPE_AIRPORT_PICKUP,
                                AirportTransfer::TYPE_AIRPORT_DROPOFF,
                                AirportTransfer::TYPE_HOTEL_TO_HOTEL,
                            ], true))
                            ->required(fn (Get $get): bool => in_array($get('transfer_type'), [
                                AirportTransfer::TYPE_AIRPORT_PICKUP,
                                AirportTransfer::TYPE_AIRPORT_DROPOFF,
                                AirportTransfer::TYPE_HOTEL_TO_HOTEL,
                            ], true))
                            ->dehydrated(false),
                        TextInput::make('origin_hotel_id')
                            ->hidden()
                            ->dehydrated()
                            ->dehydratedWhenHidden(),
                        TextInput::make('destination_hotel_id')
                            ->hidden()
                            ->dehydrated()
                            ->dehydratedWhenHidden(),
                        TextInput::make('vehicle_type')
                            ->label('Vehicle Type')
                            ->placeholder('e.g. Avanza, Innova Reborn, Toyota Hiace')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('max_passengers')
                            ->label('Maximum Passengers')
                            ->numeric()
                            ->minValue(1)
                            ->maxValue(255)
                            ->default(4)
                            ->required(),
                        TextInput::make('max_luggage')
                            ->label('Maximum Luggage')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(255)
                            ->default(2)
                            ->required(),
                        TextInput::make('one_way_price')
                            ->label('One-way Price')
                            ->numeric()
                            ->step(0.01)
                            ->minValue(0)
                            ->prefix('USD')
                            ->required(),
                        TextInput::make('return_price')
                            ->label('Return Price')
                            ->numeric()
                            ->step(0.01)
                            ->minValue(0)
                            ->prefix('USD')
                            ->required(),
                        Textarea::make('description')
                            ->label('Description')
                            ->rows(4)
                            ->columnSpanFull(),
                        FileUpload::make('thumbnail')
                            ->label('Image')
                            ->image()
                            ->imageEditor()
                            ->disk(config('filesystems.media_disk'))
                            ->directory('transfers')
                            ->visibility('private')
                            ->fetchFileInformation(false)
                            ->getUploadedFileUsing(static fn (string $file): array => [
                                'name' => basename($file),
                                'size' => 0,
                                'type' => null,
                                'url' => MediaUrl::for($file),
                            ])
                            ->maxSize(4096),
                        Toggle::make('is_active')
                            ->label('Active')
                            ->default(true),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),
                SEOFields::make(),
                SEOSchemaFields::make(),
            ]);
    }

    /**
     * @return array<string, string>
     */
    private static function searchPlaces(string $search): array
    {
        $places = app(GooglePlaces::class);

        if (! $places->isConfigured() || Str::length(trim($search)) < 3) {
            return [];
        }

        return $places->search(trim($search));
    }

    /**
     * @return array<string, string>
     */
    private static function locationSearchResults(string $search): array
    {
        $search = trim($search);

        if (Str::length($search) < 3) {
            return [];
        }

        return self::searchPlaces($search);
    }

    private static function hydratePlaceDetails(
        Get $get,
        Set $set,
        string $placeIdField,
        string $nameField,
        string $latitudeField,
        string $longitudeField,
        string $selectionField,
    ): void {
        $placeId = $get($placeIdField);

        if (! is_string($placeId) || $placeId === '') {
            return;
        }

        $set($selectionField, $placeId);

        if (! app(GooglePlaces::class)->isConfigured()
            || (filled($get($nameField)) && $get($nameField) !== 'Google Maps location'
                && filled($get($latitudeField)) && filled($get($longitudeField)))) {
            return;
        }

        $place = app(GooglePlaces::class)->getPlaceDetails($placeId);
        $set($nameField, $place['name']);
        $set($latitudeField, $place['latitude']);
        $set($longitudeField, $place['longitude']);
    }

    private static function placeLabel(?string $value, ?string $placeId, ?string $savedName = null): ?string
    {
        if (blank($value)) {
            return null;
        }

        if ($value !== $placeId) {
            return $value;
        }

        if (filled($savedName) && $savedName !== 'Google Maps location') {
            return $savedName;
        }

        $places = app(GooglePlaces::class);

        return $places->isConfigured()
            ? $places->getPlaceName($value)
            : 'Google Maps location (API key not configured)';
    }

    private static function googlePlacesHelperText(): string
    {
        return app(GooglePlaces::class)->isConfigured()
            ? 'Results are provided by Google Maps. If suggestions do not appear, check Places API (New), billing, and server-side API key access.'
            : 'Google Places is not configured.';
    }
}
