<?php

namespace App\Filament\Resources\AirportTransferBookings\Tables;

use App\Models\AirportTransferBooking;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class AirportTransferBookingsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('booking_number')
                    ->label('Booking Number')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('customer_name')
                    ->label('Customer')
                    ->searchable()
                    ->description(fn (AirportTransferBooking $record): string => $record->customer_phone),
                TextColumn::make('transfer_name')
                    ->label('Transfer')
                    ->description(fn (AirportTransferBooking $record): string => $record->origin.' - '.$record->destination)
                    ->searchable(),
                TextColumn::make('origin_area')
                    ->label('Origin Location')
                    ->toggleable(),
                TextColumn::make('destination_area')
                    ->label('Destination Location')
                    ->toggleable(),
                TextColumn::make('vehicle_type')
                    ->label('Assigned Vehicle')
                    ->toggleable(),
                TextColumn::make('service_date')
                    ->label('Service Date')
                    ->date()
                    ->sortable(),
                TextColumn::make('passengers')
                    ->label('Passengers')
                    ->numeric(),
                TextColumn::make('journey_type')
                    ->label('Journey')
                    ->formatStateUsing(fn (string $state): string => AirportTransferBooking::JOURNEY_TYPES[$state] ?? $state),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => AirportTransferBooking::STATUSES[$state] ?? $state)
                    ->color(fn (string $state): string => match ($state) {
                        'confirmed' => 'success',
                        'completed' => 'info',
                        'cancelled' => 'danger',
                        default => 'warning',
                    }),
                TextColumn::make('created_at')
                    ->label('Created At')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Booking Status')
                    ->options(AirportTransferBooking::STATUSES),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
