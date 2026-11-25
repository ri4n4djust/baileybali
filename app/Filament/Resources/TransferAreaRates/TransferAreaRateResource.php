<?php

namespace App\Filament\Resources\TransferAreaRates;

use App\Filament\Resources\TransferAreaRates\Pages\CreateTransferAreaRate;
use App\Filament\Resources\TransferAreaRates\Pages\EditTransferAreaRate;
use App\Filament\Resources\TransferAreaRates\Pages\ListTransferAreaRates;
use App\Filament\Resources\TransferAreaRates\Schemas\TransferAreaRateForm;
use App\Filament\Resources\TransferAreaRates\Tables\TransferAreaRatesTable;
use App\Models\TransferAreaRate;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class TransferAreaRateResource extends Resource
{
    protected static ?string $model = TransferAreaRate::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $recordTitleAttribute = 'origin_area';

    protected static ?string $navigationLabel = 'Area Rates';

    protected static ?string $modelLabel = 'area rate';

    protected static ?string $pluralModelLabel = 'area rates';

    protected static string|UnitEnum|null $navigationGroup = 'Transfer Management';

    protected static ?int $navigationSort = 2;

    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return TransferAreaRateForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return TransferAreaRatesTable::configure($table);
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
            'index' => ListTransferAreaRates::route('/'),
            'create' => CreateTransferAreaRate::route('/create'),
            'edit' => EditTransferAreaRate::route('/{record}/edit'),
        ];
    }
}
