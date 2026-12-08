<?php

namespace App\Filament\Resources\CatalogTags;

use App\Filament\Resources\CatalogTags\Pages\CreateCatalogTag;
use App\Filament\Resources\CatalogTags\Pages\EditCatalogTag;
use App\Filament\Resources\CatalogTags\Pages\ListCatalogTags;
use App\Filament\Resources\CatalogTags\Schemas\CatalogTagForm;
use App\Filament\Resources\CatalogTags\Tables\CatalogTagsTable;
use App\Models\CatalogTag;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class CatalogTagResource extends Resource
{
    protected static ?string $model = CatalogTag::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $navigationLabel = 'Catalog Tags';

    protected static string|UnitEnum|null $navigationGroup = 'Tour Catalog';

    protected static ?int $navigationSort = 6;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return CatalogTagForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CatalogTagsTable::configure($table);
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
            'index' => ListCatalogTags::route('/'),
            'create' => CreateCatalogTag::route('/create'),
            'edit' => EditCatalogTag::route('/{record}/edit'),
        ];
    }
}
