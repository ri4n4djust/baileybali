<?php

namespace App\Http\Controllers;

use App\Models\AirportTransfer;
use App\Models\CatalogCategory;
use App\Models\CatalogTag;
use App\Models\Daytrip;
use App\Models\DaytripItem;
use App\Models\Destination;
use App\Models\GuideArticle;
use App\Models\Region;
use App\Models\TourActivity;
use App\Services\BookableProductCatalog;
use App\Services\CurrencyConverter;
use App\Support\MediaUrl;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

class ProductCatalogController extends Controller
{
    public function index(Request $request, BookableProductCatalog $catalog, CurrencyConverter $currencyConverter): View
    {
        $filters = $request->validate([
            'tag' => ['nullable', 'string', 'max:100'],
        ]);
        $currencyRates = $currencyConverter->rates();
        $products = $catalog->activeProducts();
        $catalogTags = CatalogTag::query()
            ->active()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
        $selectedTag = $filters['tag'] ?? '';
        abort_if($selectedTag !== '' && ! $catalogTags->contains('slug', $selectedTag), 404);
        $activeTagSlugs = $catalogTags->pluck('slug')->all();
        $taggedProducts = $products->filter(fn (array $product): bool => $selectedTag !== ''
            ? in_array($selectedTag, $product['catalog_tags'], true)
            : count(array_intersect($activeTagSlugs, $product['catalog_tags'])) > 0)
            ->values();
        $slideImages = collect(Storage::disk('public')->files('slide'))
            ->filter(fn (string $path): bool => in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'webp', 'avif', 'gif'], true))
            ->sort()
            ->map(fn (string $path): string => Storage::disk('public')->url($path))
            ->values();
        $recommendedDestinations = Destination::query()
            ->with('region')
            ->where('is_active', true)
            ->orderByDesc('is_featured')
            ->orderBy('name')
            ->limit(4)
            ->get()
            ->map(fn (Destination $destination): array => [
                'name' => $destination->name,
                'slug' => $destination->slug,
                'region' => $destination->region?->name,
                'description' => $destination->short_description,
                'image' => filled($destination->thumbnail)
                    ? MediaUrl::for($destination->thumbnail)
                    : null,
            ]);
        $guideArticles = GuideArticle::query()
            ->published()
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit(6)
            ->get();

        return view('catalog.index', [
            'products' => $products->take(6),
            'taggedProducts' => $taggedProducts,
            'catalogTags' => $catalogTags,
            'selectedTag' => $selectedTag,
            'slideImages' => $slideImages,
            'recommendedDestinations' => $recommendedDestinations,
            'regions' => Region::query()->where('is_popular', true)->orderBy('name')->limit(12)->get(),
            'guideArticles' => $guideArticles,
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
            'tag' => ['nullable', 'string', 'max:100'],
            'region' => ['nullable', 'string', 'max:255'],
            'type' => ['nullable', 'string', 'in:tour-activity,daytrip'],
            'category' => ['nullable', 'string', 'max:100'],
        ]);
        $currencyRates = $currencyConverter->rates();
        $products = $catalog->searchActiveProducts(
            $filters['q'] ?? null,
            $filters['tag'] ?? null,
            $filters['region'] ?? null,
            $filters['type'] ?? null,
            $filters['category'] ?? null,
        );
        $regions = Region::query()
            ->whereHas('destinations', fn ($query) => $query->where('is_active', true))
            ->orderBy('name')
            ->pluck('name');
        $catalogTags = CatalogTag::query()
            ->active()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
        $catalogCategories = CatalogCategory::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return view('catalog.all', [
            'products' => $products,
            'query' => $filters['q'] ?? '',
            'selectedDate' => $filters['date'] ?? '',
            'selectedTag' => $filters['tag'] ?? '',
            'selectedRegion' => $filters['region'] ?? '',
            'selectedType' => $filters['type'] ?? '',
            'selectedCategory' => $filters['category'] ?? '',
            'regions' => $regions,
            'catalogTags' => $catalogTags,
            'catalogCategories' => $catalogCategories,
            'searchSuggestions' => $catalog->activeProducts()
                ->pluck('title')
                ->concat($catalogCategories->pluck('name'))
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

    public function destinations(Request $request, CurrencyConverter $currencyConverter): View
    {
        $filters = $request->validate(['region' => ['nullable', 'integer']]);
        $selectedRegion = isset($filters['region']) ? Region::query()->findOrFail($filters['region']) : null;
        $destinations = Destination::query()
            ->with('region')
            ->where('is_active', true)
            ->when($selectedRegion, fn ($query) => $query->where('region_id', $selectedRegion->id))
            ->orderByDesc('is_featured')
            ->orderBy('name')
            ->get()
            ->map(fn (Destination $destination): array => [
                'name' => $destination->name,
                'slug' => $destination->slug,
                'region' => $destination->region?->name,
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
            'selectedRegion' => $selectedRegion,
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
        $destination->load('region');

        $rawDescription = (string) ($destination->description ?? '');
        $descriptionHtml = (new HtmlSanitizer(
            (new HtmlSanitizerConfig)
                ->allowSafeElements()
                ->allowRelativeLinks()
                ->allowRelativeMedias()
        ))->sanitize($rawDescription);

        $activities = TourActivity::query()
            ->with(['region', 'destination.region'])
            ->where('is_active', true)
            ->where('destination_id', $destination->id)
            ->orderBy('title')
            ->get()
            ->map(fn (TourActivity $activity): array => $catalog->present($activity, 'tour-activity'))
            ->values();

        $daytrips = Daytrip::query()
            ->with(['items.itemable' => fn (MorphTo $morphTo) => $morphTo->morphWith([Destination::class => ['region']])])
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

        $bookable = $catalog->findActive($type, $slug);
        $product = $catalog->present($bookable, $type);
        $currencyRates = $currencyConverter->rates();
        $filters = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:today'],
            'service_date' => ['required_with:check_availability', 'nullable', 'date_format:Y-m-d', 'after_or_equal:today'],
            'participants' => ['required_with:check_availability', 'nullable', 'integer', 'min:1', 'max:'.$product['max_participants']],
            'check_availability' => ['nullable', 'in:1'],
            'booking_option' => ['nullable', 'in:daytrip,car_charter'],
        ]);

        $participants = filter_var(old('participants', $filters['participants'] ?? 1), FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => $product['max_participants']],
        ]);

        return view('catalog.show', [
            'product' => $product,
            'selectedDate' => $filters['service_date'] ?? $filters['date'] ?? '',
            'selectedParticipants' => $filters['participants'] ?? 1,
            'selectedBookingOption' => $product['car_charter_enabled'] ? ($filters['booking_option'] ?? 'daytrip') : 'daytrip',
            'charterPrice' => $bookable instanceof Daytrip && $bookable->car_charter_enabled && $participants !== false
                ? $catalog->carCharterPrice($bookable, $participants)
                : null,
            'currencyRates' => $currencyRates,
            'usdIdrRate' => $currencyRates['IDR'],
        ]);
    }
}
