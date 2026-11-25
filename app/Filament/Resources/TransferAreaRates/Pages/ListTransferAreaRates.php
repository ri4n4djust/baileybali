<?php

namespace App\Filament\Resources\TransferAreaRates\Pages;

use App\Filament\Resources\TransferAreaRates\TransferAreaRateResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListTransferAreaRates extends ListRecords
{
    protected static string $resource = TransferAreaRateResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
