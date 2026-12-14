<?php

namespace App\Filament\Resources\AirportTransfers\Tables;

use App\Models\AirportTransfer;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class AirportTransfersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['originRegion', 'destinationRegion']))
            ->columns([
                ImageColumn::make('thumbnail')
                    ->label('Image')
                    ->disk(config('filesystems.media_disk'))
                    ->visibility('private')
                    ->square(),
                TextColumn::make('title')
                    ->label('Service Name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('transfer_type')
                    ->label('Transfer Type')
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        AirportTransfer::TYPE_AIRPORT_PICKUP => 'Airport Pickup',
                        AirportTransfer::TYPE_AIRPORT_DROPOFF => 'Airport Drop-off',
                        AirportTransfer::TYPE_HOTEL_TO_HOTEL => 'Hotel to Hotel',
                        default => 'Unknown',
                    }),
                TextColumn::make('origin')
                    ->label('Origin Location')
                    ->state(fn (AirportTransfer $record): string => $record->originRegion?->name ?? $record->origin)
                    ->searchable()
                    ->description(fn (AirportTransfer $record): ?string => $record->transfer_type !== AirportTransfer::TYPE_AIRPORT_PICKUP && $record->origin_region_id === null
                        ? 'Region not configured. Edit this transfer.'
                        : null),
                TextColumn::make('destination_area')
                    ->label('Destination Location')
                    ->state(fn (AirportTransfer $record): string => $record->destinationRegion?->name ?? $record->destination_area)
                    ->searchable()
                    ->description(fn (AirportTransfer $record): ?string => $record->transfer_type !== AirportTransfer::TYPE_AIRPORT_DROPOFF && $record->destination_region_id === null
                        ? 'Region not configured. Edit this transfer.'
                        : null),
                TextColumn::make('one_way_price')
                    ->label('One-way Price')
                    ->money('USD', locale: 'en', decimalPlaces: 2)
                    ->sortable(),
                TextColumn::make('return_price')
                    ->label('Return Price')
                    ->money('USD', locale: 'en', decimalPlaces: 2)
                    ->sortable(),
                TextColumn::make('vehicle_type')
                    ->label('Vehicle')
                    ->toggleable(),
                TextColumn::make('max_passengers')
                    ->label('Capacity')
                    ->suffix(' passengers')
                    ->sortable(),
                IconColumn::make('is_active')
                    ->label('Active')
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('transfer_type')
                    ->label('Transfer Type')
                    ->options([
                        AirportTransfer::TYPE_AIRPORT_PICKUP => 'Airport Pickup',
                        AirportTransfer::TYPE_AIRPORT_DROPOFF => 'Airport Drop-off',
                        AirportTransfer::TYPE_HOTEL_TO_HOTEL => 'Hotel to Hotel',
                    ]),
                TernaryFilter::make('is_active')
                    ->label('Status')
                    ->placeholder('All statuses')
                    ->trueLabel('Active')
                    ->falseLabel('Inactive'),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
