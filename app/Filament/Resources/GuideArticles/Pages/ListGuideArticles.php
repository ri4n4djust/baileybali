<?php

namespace App\Filament\Resources\GuideArticles\Pages;

use App\Filament\Resources\GuideArticles\GuideArticleResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListGuideArticles extends ListRecords
{
    protected static string $resource = GuideArticleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
