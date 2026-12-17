<?php

namespace App\Filament\Resources\GuideArticles\Pages;

use App\Filament\Resources\GuideArticles\GuideArticleResource;
use App\Filament\Resources\GuideArticles\Schemas\GuideArticleForm;
use Filament\Resources\Pages\CreateRecord;

class CreateGuideArticle extends CreateRecord
{
    protected static string $resource = GuideArticleResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return GuideArticleForm::prepareData($data);
    }
}
