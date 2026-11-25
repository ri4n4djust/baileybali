<?php

namespace App\Filament\Resources\CurrencyExchangeRates\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class CurrencyExchangeRateForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Currency exchange rate')
                    ->description('Set how much of the selected currency equals one US dollar.')
                    ->schema([
                        TextInput::make('base_currency')
                            ->label('Base Currency')
                            ->disabled()
                            ->dehydrated(false),
                        TextInput::make('quote_currency')
                            ->label('Quote Currency')
                            ->disabled()
                            ->dehydrated(false),
                        TextInput::make('rate')
                            ->label('Exchange Rate')
                            ->numeric()
                            ->rule('decimal:0,6')
                            ->step(0.000001)
                            ->minValue(0.000001)
                            ->maxValue(999999.999999)
                            ->required()
                            ->suffix('per USD')
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
            ]);
    }
}
