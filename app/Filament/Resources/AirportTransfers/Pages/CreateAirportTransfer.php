<?php

namespace App\Filament\Resources\AirportTransfers\Pages;

use App\Filament\Resources\AirportTransfers\AirportTransferResource;
use App\Filament\Resources\AirportTransfers\Schemas\AirportTransferForm;
use Filament\Resources\Pages\CreateRecord;

class CreateAirportTransfer extends CreateRecord
{
    protected static string $resource = AirportTransferResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return AirportTransferForm::prepareData($data);
    }
}
