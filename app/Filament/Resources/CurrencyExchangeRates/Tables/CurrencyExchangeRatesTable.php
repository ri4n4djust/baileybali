<?php

namespace App\Filament\Resources\CurrencyExchangeRates\Tables;

use App\Models\CurrencyExchangeRate;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CurrencyExchangeRatesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('base_currency')
                    ->label('Base Currency'),
                TextColumn::make('quote_currency')
                    ->label('Quote Currency'),
                TextColumn::make('rate')
                    ->label('Exchange Rate')
                    ->formatStateUsing(function (string|int|float|null $state, CurrencyExchangeRate $record): string {
                        $formattedRate = rtrim(rtrim(number_format((float) $state, 6, '.', ','), '0'), '.');

                        return '1 '.$record->base_currency.' = '.$formattedRate.' '.$record->quote_currency;
                    })
                    ->sortable(),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
