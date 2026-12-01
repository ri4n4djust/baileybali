<?php

namespace App\Http\Controllers;

use App\Models\Destination;
use App\Services\BookableProductCatalog;
use App\Services\CurrencyConverter;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProductCatalogController extends Controller
{
    public function index(BookableProductCatalog $catalog, CurrencyConverter $currencyConverter): View
    {
        $currencyRates = $currencyConverter->rates();
        $products = $catalog->activeProducts();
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
            'products' => $products->take(6),
            'recommendedDestinations' => $recommendedDestinations,
            'searchSuggestions' => $products
                ->pluck('title')
                ->concat($recommendedDestinations->pluck('name'))
                ->unique()
                ->sort()
                ->values(),
            'currencyRates' => $currencyRates,
            'usdIdrRate' => $currencyRates['IDR'],
        ]);
    }

    public function all(
        Request $request,
        BookableProductCatalog $catalog,
        CurrencyConverter $currencyConverter,
    ): View {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:today'],
        ]);
        $currencyRates = $currencyConverter->rates();
        $products = $catalog->searchActiveProducts($filters['q'] ?? null);

        return view('catalog.all', [
            'products' => $products,
            'query' => $filters['q'] ?? '',
            'selectedDate' => $filters['date'] ?? '',
            'searchSuggestions' => $catalog->activeProducts()
                ->pluck('title')
                ->concat(Destination::query()
                    ->where('is_active', true)
                    ->orderBy('name')
                    ->pluck('name'))
                ->unique()
                ->sort()
                ->values(),
            'currencyRates' => $currencyRates,
            'usdIdrRate' => $currencyRates['IDR'],
        ]);
    }

    public function show(
        Request $request,
        string $type,
        string $slug,
        BookableProductCatalog $catalog,
        CurrencyConverter $currencyConverter,
    ): View|RedirectResponse {
        if ($type === 'transfer') {
            return redirect()->route('transfers.index');
        }

        $product = $catalog->present($catalog->findActive($type, $slug), $type);
        $currencyRates = $currencyConverter->rates();
        $filters = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:today'],
            'service_date' => ['required_with:check_availability', 'nullable', 'date_format:Y-m-d', 'after_or_equal:today'],
            'participants' => ['required_with:check_availability', 'nullable', 'integer', 'min:1', 'max:'.$product['max_participants']],
            'check_availability' => ['nullable', 'in:1'],
        ]);

        return view('catalog.show', [
            'product' => $product,
            'selectedDate' => $filters['service_date'] ?? $filters['date'] ?? '',
            'selectedParticipants' => $filters['participants'] ?? 1,
            'currencyRates' => $currencyRates,
            'usdIdrRate' => $currencyRates['IDR'],
        ]);
    }
}
