<?php

namespace App\Filament\Resources\TransferAreaRates\Schemas;

use App\Models\TransferAreaRate;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rules\Unique;

class TransferAreaRateForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Transfer Area Rate')
                    ->description('Add one directional route per service type. Enter the return fare separately.')
                    ->schema([
                        Select::make('transfer_type')
                            ->label('Transfer Type')
                            ->options(TransferAreaRate::transferTypeOptions())
                            ->required(),
                        TextInput::make('origin_area')
                            ->label('Origin Area')
                            ->placeholder('e.g. Ngurah Rai Airport or Seminyak')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('destination_area')
                            ->label('Destination Area')
                            ->placeholder('e.g. Ubud')
                            ->required()
                            ->maxLength(255)
                            ->unique(
                                ignoreRecord: true,
                                modifyRuleUsing: fn (Unique $rule, Get $get): Unique => $rule
                                    ->where('transfer_type', $get('transfer_type'))
                                    ->where('origin_area', $get('origin_area')),
                            ),
                        TextInput::make('one_way_price')
                            ->label('One-way Price')
                            ->numeric()
                            ->step(0.01)
                            ->minValue(0)
                            ->prefix('USD')
                            ->required(),
                        TextInput::make('return_price')
                            ->label('Return Price')
                            ->numeric()
                            ->step(0.01)
                            ->minValue(0)
                            ->prefix('USD')
                            ->required(),
                        Toggle::make('is_active')
                            ->label('Active')
                            ->default(true),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),
            ]);
    }
}
