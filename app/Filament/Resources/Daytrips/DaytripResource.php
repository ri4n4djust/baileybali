<?php

namespace App\Filament\Resources\Daytrips;

use App\Filament\Resources\Daytrips\Pages\CreateDaytrip;
use App\Filament\Resources\Daytrips\Pages\EditDaytrip;
use App\Filament\Resources\Daytrips\Pages\ListDaytrips;
use App\Filament\Resources\Daytrips\Schemas\DaytripForm;
use App\Filament\Resources\Daytrips\Tables\DaytripsTable;
use App\Models\Daytrip;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class DaytripResource extends Resource
{
    protected static ?string $model = Daytrip::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $recordTitleAttribute = 'title';

    protected static ?string $navigationLabel = 'Day Trips';

    protected static ?string $modelLabel = 'day trip';

    protected static ?string $pluralModelLabel = 'day trips';

    protected static string|\UnitEnum|null $navigationGroup = 'Tour Catalog';

    protected static ?int $navigationSort = 5;

    public static function form(Schema $schema): Schema
    {
        return DaytripForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return DaytripsTable::configure($table);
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
            'index' => ListDaytrips::route('/'),
            'create' => CreateDaytrip::route('/create'),
            'edit' => EditDaytrip::route('/{record}/edit'),
        ];
    }
}
