<?php

namespace App\Filament\Resources\GuideArticles;

use App\Filament\Resources\GuideArticles\Pages\CreateGuideArticle;
use App\Filament\Resources\GuideArticles\Pages\EditGuideArticle;
use App\Filament\Resources\GuideArticles\Pages\ListGuideArticles;
use App\Filament\Resources\GuideArticles\Schemas\GuideArticleForm;
use App\Filament\Resources\GuideArticles\Tables\GuideArticlesTable;
use App\Models\GuideArticle;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class GuideArticleResource extends Resource
{
    protected static ?string $model = GuideArticle::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $recordTitleAttribute = 'title';

    protected static ?string $navigationLabel = 'Bali Now Articles';

    protected static string|\UnitEnum|null $navigationGroup = 'Content';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return GuideArticleForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return GuideArticlesTable::configure($table);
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
            'index' => ListGuideArticles::route('/'),
            'create' => CreateGuideArticle::route('/create'),
            'edit' => EditGuideArticle::route('/{record}/edit'),
        ];
    }
}
