<?php

namespace App\Filament\Resources\TourActivities;

use App\Filament\Resources\TourActivities\Pages\CreateTourActivity;
use App\Filament\Resources\TourActivities\Pages\EditTourActivity;
use App\Filament\Resources\TourActivities\Pages\ListTourActivities;
use App\Filament\Resources\TourActivities\Schemas\TourActivityForm;
use App\Filament\Resources\TourActivities\Tables\TourActivitiesTable;
use App\Models\TourActivity;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class TourActivityResource extends Resource
{
    protected static ?string $model = TourActivity::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $recordTitleAttribute = 'title';

    protected static ?string $navigationLabel = 'Tour Activities';

    protected static string|\UnitEnum|null $navigationGroup = 'Tour Catalog';

    protected static ?int $navigationSort = 4;

    public static function form(Schema $schema): Schema
    {
        return TourActivityForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return TourActivitiesTable::configure($table);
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
            'index' => ListTourActivities::route('/'),
            'create' => CreateTourActivity::route('/create'),
            'edit' => EditTourActivity::route('/{record}/edit'),
        ];
    }
}
