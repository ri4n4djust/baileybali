<?php

namespace App\Filament\Resources\Orders\Tables;

use App\Models\Order;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class OrdersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('order_number')
                    ->label('Order Number')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('customer_name')
                    ->label('Customer')
                    ->searchable()
                    ->description(fn (Order $record): string => $record->customer_phone),
                TextColumn::make('product_name')
                    ->label('Product')
                    ->description(fn (Order $record): string => Order::PRODUCT_TYPE_LABELS[$record->product_type] ?? $record->product_type)
                    ->searchable(),
                TextColumn::make('service_date')
                    ->label('Service Date')
                    ->date()
                    ->sortable(),
                TextColumn::make('participants')
                    ->label('Participants')
                    ->numeric(),
                TextColumn::make('total_amount')
                    ->label('Total')
                    ->money('IDR', locale: 'en', decimalPlaces: 0)
                    ->sortable(),
                TextColumn::make('order_status')
                    ->label('Order Status')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => Order::ORDER_STATUSES[$state] ?? $state)
                    ->color(fn (string $state): string => match ($state) {
                        'confirmed' => 'success',
                        'completed' => 'info',
                        'cancelled' => 'danger',
                        default => 'warning',
                    }),
                TextColumn::make('payment_status')
                    ->label('Payment')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => Order::PAYMENT_STATUSES[$state] ?? $state)
                    ->color(fn (string $state): string => match ($state) {
                        'paid' => 'success',
                        'partially_paid' => 'info',
                        'refunded' => 'gray',
                        default => 'warning',
                    }),
                TextColumn::make('created_at')
                    ->label('Created At')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('order_status')
                    ->label('Order Status')
                    ->options(Order::ORDER_STATUSES),
                SelectFilter::make('payment_status')
                    ->label('Payment Status')
                    ->options(Order::PAYMENT_STATUSES),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
