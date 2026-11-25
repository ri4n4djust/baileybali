<?php

namespace App\Http\Controllers;

use App\Models\AirportTransfer;
use App\Services\BookableProductCatalog;
use App\Services\CurrencyConverter;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class TransferCatalogController extends Controller
{
    public function index(BookableProductCatalog $catalog, CurrencyConverter $currencyConverter): View
    {
        $transfers = AirportTransfer::query()
            ->where('is_active', true)
            ->orderBy('title')
            ->get()
            ->map(function (AirportTransfer $transfer) use ($catalog): array {
                return $catalog->present($transfer, 'transfer') + [
                    'vehicle_type' => $transfer->vehicle_type,
                    'max_passengers' => $transfer->max_passengers,
                    'max_luggage' => $transfer->max_luggage,
                    'transfer_type_label' => $this->transferTypeLabel($transfer),
                ];
            });
        $currencyRates = $currencyConverter->rates();

        return view('transfers.index', [
            'transfers' => $transfers,
            'transferTypes' => AirportTransfer::transferTypeOptions(),
            'currencyRates' => $currencyRates,
            'usdIdrRate' => $currencyRates['IDR'],
        ]);
    }

    public function show(AirportTransfer $airportTransfer): RedirectResponse
    {
        abort_unless($airportTransfer->is_active, 404);

        return redirect()->route('transfers.index');
    }

    public function redirectLegacyTransfer(string $slug): RedirectResponse
    {
        return redirect()->route('transfers.index');
    }

    private function transferTypeLabel(AirportTransfer $transfer): string
    {
        return match ($transfer->transfer_type) {
            AirportTransfer::TYPE_AIRPORT_PICKUP => 'Airport Pickup',
            AirportTransfer::TYPE_AIRPORT_DROPOFF => 'Airport Drop-off',
            AirportTransfer::TYPE_HOTEL_TO_HOTEL => 'Hotel to Hotel',
            default => 'Transfer',
        };
    }
}
