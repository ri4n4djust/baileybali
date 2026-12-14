<?php

namespace App\Filament\Resources\Regions\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class RegionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('thumbnail')
                    ->label('Photo')
                    ->disk(config('filesystems.media_disk'))
                    ->visibility('private')
                    ->square(),
                TextColumn::make('name')->label('Region Name')->searchable()->sortable(),
                IconColumn::make('is_popular')->label('Popular')->boolean()->sortable(),
                TextColumn::make('destinations_count')->counts('destinations')->label('Destinations')->sortable(),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->modalDescription('Destinations in these regions will remain, but will no longer have a region.'),
                ]),
            ]);
    }
}
