<?php

namespace App\Filament\Resources\TransferAreaRates\Pages;

use App\Filament\Resources\TransferAreaRates\TransferAreaRateResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditTransferAreaRate extends EditRecord
{
    protected static string $resource = TransferAreaRateResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
