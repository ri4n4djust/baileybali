<?php

namespace App\Filament\Resources\AirportTransfers\Schemas;

use App\Models\AirportTransfer;
use App\Models\Region;
use App\Support\MediaUrl;
use Closure;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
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
    private const AIRPORT_LABEL = 'Ngurah Rai International Airport (DPS)';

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
                            ->afterStateUpdated(function (Set $set): void {
                                $set('origin_region_id', null);
                                $set('destination_region_id', null);
                            }),
                        Select::make('origin_region_id')
                            ->label('Pickup Region')
                            ->relationship('originRegion', 'name')
                            ->searchable()
                            ->preload()
                            ->visible(fn (Get $get): bool => $get('transfer_type') !== AirportTransfer::TYPE_AIRPORT_PICKUP)
                            ->required(fn (Get $get): bool => $get('transfer_type') !== AirportTransfer::TYPE_AIRPORT_PICKUP),
                        Select::make('destination_region_id')
                            ->label('Destination Region')
                            ->relationship('destinationRegion', 'name')
                            ->searchable()
                            ->preload()
                            ->visible(fn (Get $get): bool => $get('transfer_type') !== AirportTransfer::TYPE_AIRPORT_DROPOFF)
                            ->required(fn (Get $get): bool => $get('transfer_type') !== AirportTransfer::TYPE_AIRPORT_DROPOFF),
                        TextInput::make('vehicle_type')
                            ->label('Vehicle Type')
                            ->placeholder('e.g. Avanza, Innova Reborn, Toyota Hiace')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('max_passengers')
                            ->label('Maximum passengers for base fare')
                            ->integer()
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
                        Repeater::make('passenger_rates')
                            ->label('Additional passenger fares')
                            ->helperText('Base fare applies from 1 to the base maximum. Add non-overlapping ranges above it; unlisted passenger counts cannot be booked.')
                            ->default([])
                            ->schema([
                                TextInput::make('min_passengers')
                                    ->label('Minimum passengers')
                                    ->integer()->minValue(1)->maxValue(255)->required(),
                                TextInput::make('max_passengers')
                                    ->label('Maximum passengers')
                                    ->integer()->minValue(1)->maxValue(255)->required(),
                                TextInput::make('one_way_price')
                                    ->label('One-way price per vehicle')
                                    ->numeric()->minValue(0)->maxValue(9999999999.99)->step(0.01)->rules(['decimal:0,2'])->prefix('USD')->required(),
                                TextInput::make('return_price')
                                    ->label('Return price per vehicle')
                                    ->numeric()->minValue(0)->maxValue(9999999999.99)->step(0.01)->rules(['decimal:0,2'])->prefix('USD')->required(),
                            ])
                            ->rules([
                                fn (Get $get): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get): void {
                                    if (! is_array($value)) {
                                        return;
                                    }

                                    $ranges = [[1, (int) $get('max_passengers')]];
                                    foreach ($value as $rate) {
                                        if (! is_array($rate) || ! isset($rate['min_passengers'], $rate['max_passengers'])) {
                                            continue;
                                        }
                                        $min = (int) $rate['min_passengers'];
                                        $max = (int) $rate['max_passengers'];
                                        if ($min > $max) {
                                            $fail('The minimum passengers must not exceed the maximum.');

                                            return;
                                        }
                                        foreach ($ranges as [$otherMin, $otherMax]) {
                                            if ($min <= $otherMax && $max >= $otherMin) {
                                                $fail('Passenger ranges must not overlap, including the base fare.');

                                                return;
                                            }
                                        }
                                        $ranges[] = [$min, $max];
                                    }
                                },
                            ])
                            ->columns(4)
                            ->addActionLabel('Add passenger fare')
                            ->collapsible()
                            ->columnSpanFull(),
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

    public static function prepareData(array $data): array
    {
        $isPickup = $data['transfer_type'] === AirportTransfer::TYPE_AIRPORT_PICKUP;
        $isDropoff = $data['transfer_type'] === AirportTransfer::TYPE_AIRPORT_DROPOFF;
        $data['origin_region_id'] = $isPickup ? null : $data['origin_region_id'];
        $data['destination_region_id'] = $isDropoff ? null : $data['destination_region_id'];
        $data['origin'] = $isPickup ? self::AIRPORT_LABEL : Region::query()->findOrFail($data['origin_region_id'])->name;
        $data['destination_area'] = $isDropoff ? self::AIRPORT_LABEL : Region::query()->findOrFail($data['destination_region_id'])->name;
        $data['origin_place_id'] = null;
        $data['destination_place_id'] = null;
        $data['origin_latitude'] = $isPickup ? -8.7482 : null;
        $data['origin_longitude'] = $isPickup ? 115.1675 : null;
        $data['destination_latitude'] = $isDropoff ? -8.7482 : null;
        $data['destination_longitude'] = $isDropoff ? 115.1675 : null;
        $data['origin_hotel_id'] = null;
        $data['destination_hotel_id'] = null;

        return $data;
    }
}
