<?php

namespace App\Http\Controllers;

use App\Models\Destination;
use App\Services\BookableProductCatalog;
use App\Services\CurrencyConverter;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;

class ProductCatalogController extends Controller
{
    public function index(BookableProductCatalog $catalog, CurrencyConverter $currencyConverter): View
    {
        $currencyRates = $currencyConverter->rates();
        $recommendedDestinations = Destination::query()
            ->where('is_active', true)
            ->orderByDesc('is_featured')
            ->orderBy('name')
            ->limit(4)
            ->get()
            ->map(fn (Destination $destination): array => [
                'name' => $destination->name,
                'region' => $destination->region,
                'description' => $destination->short_description,
                'image' => filled($destination->thumbnail)
                    ? Storage::disk('public')->url($destination->thumbnail)
                    : null,
            ]);

        return view('catalog.index', [
            'products' => $catalog->activeProducts(),
            'recommendedDestinations' => $recommendedDestinations,
            'currencyRates' => $currencyRates,
            'usdIdrRate' => $currencyRates['IDR'],
        ]);
    }

    public function show(
        string $type,
        string $slug,
        BookableProductCatalog $catalog,
        CurrencyConverter $currencyConverter,
    ): View|RedirectResponse {
        if ($type === 'transfer') {
            return redirect()->route('transfers.index');
        }

        $product = $catalog->findActive($type, $slug);
        $currencyRates = $currencyConverter->rates();

        return view('catalog.show', [
            'product' => $catalog->present($product, $type),
            'currencyRates' => $currencyRates,
            'usdIdrRate' => $currencyRates['IDR'],
        ]);
    }
}
