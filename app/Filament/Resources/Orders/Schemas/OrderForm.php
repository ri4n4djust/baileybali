<?php

namespace App\Filament\Resources\Orders\Schemas;

use App\Models\Order;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class OrderForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Order Information')
                    ->schema([
                        TextInput::make('order_number')
                            ->label('Order Number')
                            ->disabled()
                            ->dehydrated(false),
                        TextInput::make('product_type')
                            ->label('Product Type')
                            ->formatStateUsing(fn (?string $state): ?string => Order::PRODUCT_TYPE_LABELS[$state] ?? $state)
                            ->disabled()
                            ->dehydrated(false),
                        TextInput::make('product_name')
                            ->label('Product')
                            ->disabled()
                            ->dehydrated(false),
                        TextInput::make('booking_option')
                            ->label('Booking Option')
                            ->formatStateUsing(fn (?string $state): ?string => Order::BOOKING_OPTIONS[$state] ?? $state)
                            ->placeholder('Not applicable')
                            ->disabled()
                            ->dehydrated(false),
                        TextInput::make('service_date')
                            ->label('Service Date')
                            ->disabled()
                            ->dehydrated(false),
                        TextInput::make('participants')
                            ->label('Participants / Passengers')
                            ->disabled()
                            ->dehydrated(false),
                        TextInput::make('quantity')
                            ->label('Billed Quantity')
                            ->disabled()
                            ->dehydrated(false),
                        TextInput::make('unit_price')
                            ->label('Unit Price')
                            ->prefix('USD')
                            ->placeholder('Awaiting confirmation')
                            ->disabled()
                            ->dehydrated(false),
                        TextInput::make('total_amount')
                            ->label('Total')
                            ->prefix('USD')
                            ->placeholder('Awaiting confirmation')
                            ->disabled()
                            ->dehydrated(false),
                        TextInput::make('deposit_amount')
                            ->label('30% Deposit Amount')
                            ->prefix('USD')
                            ->placeholder('Awaiting confirmation')
                            ->disabled()
                            ->dehydrated(false),
                        TextInput::make('payment_option')
                            ->label('Payment Option')
                            ->formatStateUsing(fn (?string $state): ?string => Order::PAYMENT_OPTIONS[$state] ?? $state)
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
                Section::make('Order Management')
                    ->schema([
                        Select::make('order_status')
                            ->label('Order Status')
                            ->options(Order::ORDER_STATUSES)
                            ->required(),
                        Select::make('payment_status')
                            ->label('Payment Status')
                            ->options(Order::PAYMENT_STATUSES)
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
