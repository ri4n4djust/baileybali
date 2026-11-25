<?php

namespace App\Filament\Resources\TourActivities\Pages;

use App\Filament\Resources\TourActivities\TourActivityResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListTourActivities extends ListRecords
{
    protected static string $resource = TourActivityResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
