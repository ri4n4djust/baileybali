<?php

namespace App\Filament\Resources\GeneralReviews;

use App\Filament\Resources\GeneralReviews\Pages\ManageGeneralReviews;
use App\Models\GeneralReview;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class GeneralReviewResource extends Resource
{
    protected static ?string $model = GeneralReview::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static ?string $navigationLabel = 'Reviews';

    protected static string|UnitEnum|null $navigationGroup = 'Order Management';

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Name')->searchable(),
                TextColumn::make('rating')->label('Rating')->suffix(' / 5')->sortable(),
                TextColumn::make('comment')->label('Comment')->wrap()->placeholder('-'),
                TextColumn::make('created_at')->label('Submitted')->dateTime()->sortable(),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageGeneralReviews::route('/'),
        ];
    }
}
