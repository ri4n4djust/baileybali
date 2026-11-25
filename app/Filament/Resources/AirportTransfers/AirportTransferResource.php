<?php

namespace App\Filament\Resources\AirportTransfers;

use App\Filament\Resources\AirportTransfers\Pages\CreateAirportTransfer;
use App\Filament\Resources\AirportTransfers\Pages\EditAirportTransfer;
use App\Filament\Resources\AirportTransfers\Pages\ListAirportTransfers;
use App\Filament\Resources\AirportTransfers\Schemas\AirportTransferForm;
use App\Filament\Resources\AirportTransfers\Tables\AirportTransfersTable;
use App\Models\AirportTransfer;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class AirportTransferResource extends Resource
{
    protected static ?string $model = AirportTransfer::class;

    protected static ?string $slug = 'transfers';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $recordTitleAttribute = 'title';

    protected static ?string $navigationLabel = 'Transfer';

    protected static ?string $modelLabel = 'Transfer';

    protected static ?string $pluralModelLabel = 'Transfers';

    protected static string|\UnitEnum|null $navigationGroup = 'Tour Catalog';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return AirportTransferForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AirportTransfersTable::configure($table);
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
            'index' => ListAirportTransfers::route('/'),
            'create' => CreateAirportTransfer::route('/create'),
            'edit' => EditAirportTransfer::route('/{record}/edit'),
        ];
    }
}
