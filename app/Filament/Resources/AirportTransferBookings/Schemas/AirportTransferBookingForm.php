<?php

namespace App\Filament\Resources\AirportTransferBookings\Schemas;

use App\Models\AirportTransferBooking;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class AirportTransferBookingForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Transfer Booking')
                    ->schema([
                        TextInput::make('booking_number')
                            ->label('Booking Number')
                            ->disabled()
                            ->dehydrated(false),
                        TextInput::make('transfer_name')
                            ->label('Transfer Service')
                            ->disabled()
                            ->dehydrated(false),
                        TextInput::make('transfer_type')
                            ->label('Transfer Type')
                            ->disabled()
                            ->dehydrated(false),
                        TextInput::make('journey_type')
                            ->label('Journey Type')
                            ->formatStateUsing(fn (?string $state): ?string => AirportTransferBooking::JOURNEY_TYPES[$state] ?? $state)
                            ->disabled()
                            ->dehydrated(false),
                        TextInput::make('origin')
                            ->label('Pickup')
                            ->disabled()
                            ->dehydrated(false),
                        TextInput::make('origin_area')
                            ->label('Origin Location')
                            ->disabled()
                            ->dehydrated(false),
                        TextInput::make('destination')
                            ->label('Drop-off')
                            ->disabled()
                            ->dehydrated(false),
                        TextInput::make('destination_area')
                            ->label('Destination Location')
                            ->disabled()
                            ->dehydrated(false),
                        TextInput::make('vehicle_type')
                            ->label('Assigned Vehicle')
                            ->placeholder('Assign a vehicle after reviewing the passenger count.')
                            ->maxLength(255),
                        TextInput::make('service_date')
                            ->label('Service Date')
                            ->disabled()
                            ->dehydrated(false),
                        TextInput::make('service_time')
                            ->label('Service Time')
                            ->disabled()
                            ->dehydrated(false),
                        TextInput::make('return_date')
                            ->label('Return Date')
                            ->disabled()
                            ->dehydrated(false),
                        TextInput::make('return_time')
                            ->label('Return Time')
                            ->disabled()
                            ->dehydrated(false),
                        TextInput::make('passengers')
                            ->label('Passengers')
                            ->disabled()
                            ->dehydrated(false),
                        TextInput::make('unit_price')
                            ->label('Price per Vehicle')
                            ->prefix('IDR')
                            ->disabled()
                            ->dehydrated(false),
                        TextInput::make('flight_number')
                            ->label('Flight Number')
                            ->disabled()
                            ->dehydrated(false),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),
                Section::make('Customer Information')
                    ->schema([
                        TextInput::make('customer_name')
                            ->label('Name')
                            ->disabled()
                            ->dehydrated(false),
                        TextInput::make('customer_email')
                            ->label('Email')
                            ->disabled()
                            ->dehydrated(false),
                        TextInput::make('customer_phone')
                            ->label('Phone Number')
                            ->disabled()
                            ->dehydrated(false),
                        Textarea::make('customer_note')
                            ->label('Customer Notes')
                            ->disabled()
                            ->dehydrated(false)
                            ->columnSpanFull(),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),
                Section::make('Booking Management')
                    ->schema([
                        Select::make('status')
                            ->label('Booking Status')
                            ->options(AirportTransferBooking::STATUSES)
                            ->required(),
                        Textarea::make('admin_note')
                            ->label('Admin Notes')
                            ->rows(4)
                            ->columnSpanFull(),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),
            ]);
    }
}
