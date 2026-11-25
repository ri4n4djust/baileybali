<?php

namespace App\Filament\Resources\Daytrips\Pages;

use App\Filament\Resources\Daytrips\DaytripResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditDaytrip extends EditRecord
{
    protected static string $resource = DaytripResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
