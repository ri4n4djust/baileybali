<?php

namespace App\Filament\Resources\GuideArticles\Pages;

use App\Filament\Resources\GuideArticles\GuideArticleResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditGuideArticle extends EditRecord
{
    protected static string $resource = GuideArticleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
