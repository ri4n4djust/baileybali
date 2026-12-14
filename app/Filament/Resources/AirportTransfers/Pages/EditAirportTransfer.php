<?php

namespace App\Filament\Resources\AirportTransfers\Pages;

use App\Filament\Resources\AirportTransfers\AirportTransferResource;
use App\Filament\Resources\AirportTransfers\Schemas\AirportTransferForm;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditAirportTransfer extends EditRecord
{
    protected static string $resource = AirportTransferResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        return AirportTransferForm::prepareData($data);
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
