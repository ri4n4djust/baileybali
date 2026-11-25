<?php

namespace App\Filament\Resources\Daytrips\Pages;

use App\Filament\Resources\Daytrips\DaytripResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListDaytrips extends ListRecords
{
    protected static string $resource = DaytripResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
