<?php

namespace App\Filament\Resources\TransferAreaRates\Tables;

use App\Models\TransferAreaRate;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class TransferAreaRatesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('transfer_type')
                    ->label('Transfer Type')
                    ->formatStateUsing(fn (string $state): string => TransferAreaRate::transferTypeOptions()[$state] ?? $state)
                    ->sortable(),
                TextColumn::make('origin_area')
                    ->label('Origin Area')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('destination_area')
                    ->label('Destination Area')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('one_way_price')
                    ->label('One-way Price')
                    ->money('IDR', locale: 'en', decimalPlaces: 0)
                    ->sortable(),
                TextColumn::make('return_price')
                    ->label('Return Price')
                    ->money('IDR', locale: 'en', decimalPlaces: 0)
                    ->sortable(),
                IconColumn::make('is_active')
                    ->label('Active')
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('transfer_type')
                    ->label('Transfer Type')
                    ->options(TransferAreaRate::transferTypeOptions()),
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
