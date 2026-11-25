<?php

namespace App\Filament\Resources\TourActivities\Pages;

use App\Filament\Resources\TourActivities\TourActivityResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditTourActivity extends EditRecord
{
    protected static string $resource = TourActivityResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
