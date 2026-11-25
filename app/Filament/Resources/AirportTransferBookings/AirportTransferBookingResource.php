<?php

namespace App\Filament\Resources\AirportTransferBookings;

use App\Filament\Resources\AirportTransferBookings\Pages\EditAirportTransferBooking;
use App\Filament\Resources\AirportTransferBookings\Pages\ListAirportTransferBookings;
use App\Filament\Resources\AirportTransferBookings\Schemas\AirportTransferBookingForm;
use App\Filament\Resources\AirportTransferBookings\Tables\AirportTransferBookingsTable;
use App\Models\AirportTransferBooking;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class AirportTransferBookingResource extends Resource
{
    protected static ?string $model = AirportTransferBooking::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $recordTitleAttribute = 'booking_number';

    protected static ?string $navigationLabel = 'Transfer Bookings';

    protected static ?string $modelLabel = 'transfer booking';

    protected static ?string $pluralModelLabel = 'transfer bookings';

    protected static string|UnitEnum|null $navigationGroup = 'Transfer Management';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return AirportTransferBookingForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AirportTransferBookingsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAirportTransferBookings::route('/'),
            'edit' => EditAirportTransferBooking::route('/{record}/edit'),
        ];
    }
}
