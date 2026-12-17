<?php

namespace App\Filament\Resources\GuideArticles\Pages;

use App\Filament\Resources\GuideArticles\GuideArticleResource;
use App\Filament\Resources\GuideArticles\Schemas\GuideArticleForm;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditGuideArticle extends EditRecord
{
    protected static string $resource = GuideArticleResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        return GuideArticleForm::prepareData($data);
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
