<?php

namespace App\Filament\Resources\CurrencyExchangeRates;

use App\Filament\Resources\CurrencyExchangeRates\Pages\EditCurrencyExchangeRate;
use App\Filament\Resources\CurrencyExchangeRates\Pages\ListCurrencyExchangeRates;
use App\Filament\Resources\CurrencyExchangeRates\Schemas\CurrencyExchangeRateForm;
use App\Filament\Resources\CurrencyExchangeRates\Tables\CurrencyExchangeRatesTable;
use App\Models\CurrencyExchangeRate;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class CurrencyExchangeRateResource extends Resource
{
    protected static ?string $model = CurrencyExchangeRate::class;

    protected static ?string $slug = 'currency-exchange-rates';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCurrencyDollar;

    protected static ?string $navigationLabel = 'Currency Rate';

    protected static ?string $modelLabel = 'Currency Rate';

    protected static ?string $pluralModelLabel = 'Currency Rate';

    protected static string|\UnitEnum|null $navigationGroup = 'Settings';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return CurrencyExchangeRateForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CurrencyExchangeRatesTable::configure($table);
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
            'index' => ListCurrencyExchangeRates::route('/'),
            'edit' => EditCurrencyExchangeRate::route('/{record}/edit'),
        ];
    }
}
