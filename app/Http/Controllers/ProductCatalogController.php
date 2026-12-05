<?php

namespace App\Http\Controllers;

use App\Models\AirportTransfer;
use App\Models\Daytrip;
use App\Models\DaytripItem;
use App\Models\Destination;
use App\Models\TourActivity;
use App\Services\BookableProductCatalog;
use App\Services\CurrencyConverter;
use App\Support\MediaUrl;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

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
                'slug' => $destination->slug,
                'region' => $destination->region,
                'description' => $destination->short_description,
                'image' => filled($destination->thumbnail)
                    ? MediaUrl::for($destination->thumbnail)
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

    public function destinations(CurrencyConverter $currencyConverter): View
    {
        $destinations = Destination::query()
            ->where('is_active', true)
            ->orderByDesc('is_featured')
            ->orderBy('name')
            ->get()
            ->map(fn (Destination $destination): array => [
                'name' => $destination->name,
                'slug' => $destination->slug,
                'region' => $destination->region,
                'description' => $destination->short_description,
                'description_html' => (new HtmlSanitizer(
                    (new HtmlSanitizerConfig)
                        ->allowSafeElements()
                        ->allowRelativeLinks()
                        ->allowRelativeMedias()
                ))->sanitize((string) ($destination->description ?? '')),
                'image' => filled($destination->thumbnail)
                    ? MediaUrl::for($destination->thumbnail)
                    : null,
            ]);

        $currencyRates = $currencyConverter->rates();

        return view('catalog.destinations', [
            'destinations' => $destinations,
            'currencyRates' => $currencyRates,
            'usdIdrRate' => $currencyRates['IDR'],
        ]);
    }

    public function destination(
        Destination $destination,
        BookableProductCatalog $catalog,
        CurrencyConverter $currencyConverter,
    ): View {
        abort_unless($destination->is_active, 404);

        $rawDescription = (string) ($destination->description ?? '');
        $descriptionHtml = (new HtmlSanitizer(
            (new HtmlSanitizerConfig)
                ->allowSafeElements()
                ->allowRelativeLinks()
                ->allowRelativeMedias()
        ))->sanitize($rawDescription);

        $activities = TourActivity::query()
            ->with('destination')
            ->where('is_active', true)
            ->where('destination_id', $destination->id)
            ->orderBy('title')
            ->get()
            ->map(fn (TourActivity $activity): array => $catalog->present($activity, 'tour-activity'))
            ->values();

        $daytrips = Daytrip::query()
            ->with('items.itemable')
            ->where('is_active', true)
            ->get()
            ->filter(function (Daytrip $daytrip) use ($destination): bool {
                return $daytrip->items->contains(
                    fn (DaytripItem $item): bool => $item->itemable_type === Destination::class
                        && (int) $item->itemable_id === $destination->id
                );
            })
            ->map(fn (Daytrip $daytrip): array => $catalog->present($daytrip, 'daytrip'))
            ->values();

        $transfers = AirportTransfer::query()
            ->where('is_active', true)
            ->get()
            ->filter(function (AirportTransfer $transfer) use ($destination): bool {
                $needle = mb_strtolower($destination->name);

                return str_contains(mb_strtolower($transfer->origin), $needle)
                    || str_contains(mb_strtolower($transfer->destination_area), $needle);
            })
            ->map(fn (AirportTransfer $transfer): array => $catalog->present($transfer, 'transfer'))
            ->values();

        $currencyRates = $currencyConverter->rates();

        return view('catalog.destination', [
            'destination' => $destination,
            'descriptionHtml' => $descriptionHtml,
            'activities' => $activities,
            'daytrips' => $daytrips,
            'transfers' => $transfers,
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
