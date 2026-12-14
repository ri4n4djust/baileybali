<?php

namespace App\Services;

use App\Models\AirportTransfer;
use App\Models\Daytrip;
use App\Models\DaytripItem;
use App\Models\Destination;
use App\Models\ReviewRequest;
use App\Models\TourActivity;
use App\Support\MediaUrl;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Collection;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

class BookableProductCatalog
{
    public function __construct(private CurrencyConverter $currencyConverter) {}

    public function activeProducts(): Collection
    {
        return collect()
            ->concat(TourActivity::query()
                ->with(['region', 'destination.region', 'categories' => fn ($query) => $query->where('is_active', true)])
                ->where('is_active', true)
                ->orderBy('title')
                ->get()
                ->map(fn (TourActivity $product): array => $this->present($product, 'tour-activity') + [
                    'categories' => $product->categories->map->only(['name', 'slug'])->all(),
                ]))
            ->concat(Daytrip::query()
                ->with([
                    'items.itemable' => fn (MorphTo $morphTo) => $morphTo->morphWith([Destination::class => ['region']]),
                    'categories' => fn ($query) => $query->where('is_active', true),
                ])
                ->where('is_active', true)
                ->orderBy('title')
                ->get()
                ->map(fn (Daytrip $product): array => $this->present($product, 'daytrip') + [
                    'categories' => $product->categories->map->only(['name', 'slug'])->all(),
                ]))
            ->values();
    }

    public function searchActiveProducts(?string $query, ?string $tag = null, ?string $region = null, ?string $type = null, ?string $category = null): Collection
    {
        $needle = mb_strtolower(trim($query ?? ''));
        $products = $this->activeProducts();

        $type = mb_strtolower(trim($type ?? ''));
        if ($type !== '') {
            $products = $products->filter(fn (array $product): bool => $product['type'] === $type);
        }

        if (filled($category)) {
            $products = $products->filter(fn (array $product): bool => collect($product['categories'])
                ->contains('slug', $category));
        }

        if ($needle !== '') {
            $products = $products->filter(fn (array $product): bool => str_contains(
                mb_strtolower(implode(' ', [
                    $product['title'],
                    $product['subtitle'],
                    $product['description'],
                    $product['type_label'],
                    implode(' ', $product['regions']),
                    implode(' ', array_column($product['categories'], 'name')),
                ])),
                $needle,
            ));
        }

        $region = mb_strtolower(trim($region ?? ''));
        if ($region !== '') {
            $products = $products->filter(fn (array $product): bool => collect($product['regions'])
                ->contains(fn (string $productRegion): bool => mb_strtolower($productRegion) === $region));
        }

        $tag = mb_strtolower(trim($tag ?? ''));
        $products = match ($tag) {
            'feature' => $products->filter(fn (array $product): bool => in_array('feature', $product['catalog_tags'], true)),
            'popular' => $products
                ->filter(fn (array $product): bool => in_array('popular', $product['catalog_tags'], true))
                ->sortByDesc(fn (array $product): float => ($product['review_count'] * 100) + $product['rating']),
            'best-price' => $products
                ->filter(fn (array $product): bool => in_array('best-price', $product['catalog_tags'], true))
                ->sortBy(fn (array $product): float => (float) $product['regular_price']),
            'special-offer' => $products->filter(fn (array $product): bool => in_array('special-offer', $product['catalog_tags'], true)),
            'top-pick' => $products
                ->filter(fn (array $product): bool => in_array('top-pick', $product['catalog_tags'], true))
                ->sortByDesc(fn (array $product): float => $product['rating']),
            default => $tag === ''
                ? $products
                : $products->filter(fn (array $product): bool => in_array($tag, $product['catalog_tags'], true)),
        };

        return $products->values();
    }

    public function findActive(string $type, string $slug): TourActivity|Daytrip|AirportTransfer
    {
        return match ($type) {
            'tour-activity' => TourActivity::query()
                ->with(['region', 'destination.region'])
                ->where('is_active', true)
                ->where('slug', $slug)
                ->firstOrFail(),
            'daytrip' => Daytrip::query()
                ->with(['items.itemable' => fn (MorphTo $morphTo) => $morphTo->morphWith([Destination::class => ['region']])])
                ->where('is_active', true)
                ->where('slug', $slug)
                ->firstOrFail(),
            'transfer' => AirportTransfer::query()
                ->where('is_active', true)
                ->where('slug', $slug)
                ->firstOrFail(),
            default => abort(404),
        };
    }

    /**
     * @return array{
     *     type: string,
     *     type_label: string,
     *     slug: string,
     *     title: string,
     *     subtitle: string,
     *     description: string,
     *     description_html: string,
     *     image: string|null,
     *     gallery: array<int, string>,
     *     price: string,
     *     one_way_price: string|null,
     *     return_price: string|null,
     *     regular_price: string,
     *     has_discount: bool,
     *     pricing_tiers: array,
     *     car_charter_enabled: bool,
     *     car_charter_rates: array,
     *     unit_label: string,
     *     max_participants: int,
     *     inclusions: array,
     *     exclusions: array,
     *     itinerary: array,
     *     rating: float,
     *     review_count: int,
     *     reviews: array,
     *     destination_name: string|null,
     *     regions: array<int, string>,
     *     is_featured: bool,
     *     catalog_tags: array<int, string>
     * }
     */
    public function present(TourActivity|Daytrip|AirportTransfer $product, string $type): array
    {
        $regularPrice = (string) ($product instanceof AirportTransfer ? $product->one_way_price : $product->price);
        $price = $regularPrice;
        $pricingTiers = $product instanceof Daytrip || $product instanceof TourActivity
            ? collect($product->pricing_tiers ?? [])
                ->filter(fn (mixed $tier): bool => is_array($tier))
                ->map(fn (array $tier): array => [
                    'min_people' => (int) ($tier['min_people'] ?? 0),
                    'max_people' => (int) ($tier['max_people'] ?? 0),
                    'discount_percentage' => (float) ($tier['discount_percentage'] ?? 0),
                ])
                ->filter(fn (array $tier): bool => $tier['min_people'] >= 1
                    && $tier['max_people'] >= $tier['min_people']
                    && $tier['discount_percentage'] >= 0
                    && $tier['discount_percentage'] <= 100)
                ->sortBy('min_people')
                ->values()
                ->all()
            : [];
        $rawDescription = (string) ($product->description ?? '');
        $description = trim(preg_replace('/\s+/', ' ', strip_tags($rawDescription)) ?? '');
        $descriptionHtml = (new HtmlSanitizer(
            (new HtmlSanitizerConfig)
                ->allowSafeElements()
                ->allowRelativeLinks()
                ->allowRelativeMedias()
        ))->sanitize($rawDescription);

        $reviewRequests = ReviewRequest::query()
            ->with('order')
            ->whereNotNull('submitted_at')
            ->whereNotNull('rating')
            ->whereHas('order', fn ($query) => $query
                ->where('product_type', $type)
                ->where('product_id', $product->id))
            ->latest('submitted_at')
            ->get();

        $rating = $reviewRequests->isEmpty()
            ? 0.0
            : round((float) $reviewRequests->avg('rating'), 1);

        $reviews = $reviewRequests
            ->take(6)
            ->map(fn (ReviewRequest $review): array => [
                'customer_name' => (string) ($review->order?->customer_name ?? 'Verified guest'),
                'rating' => (int) $review->rating,
                'comment' => (string) ($review->comment ?? ''),
                'submitted_at' => $review->submitted_at,
            ])
            ->all();

        $destinationName = $product instanceof TourActivity
            ? $product->destination?->name
            : null;
        $regions = match (true) {
            $product instanceof TourActivity => collect([$product->region?->name ?? $product->destination?->region?->name])
                ->filter(fn (mixed $region): bool => is_string($region) && filled($region))
                ->values()
                ->all(),
            $product instanceof Daytrip => $product->items
                ->map(fn (DaytripItem $item): mixed => $item->itemable instanceof Destination
                    ? $item->itemable->region?->name
                    : null)
                ->filter(fn (mixed $region): bool => is_string($region) && filled($region))
                ->unique()
                ->values()
                ->all(),
            default => [],
        };
        $catalogTags = collect($product->catalog_tags ?? [])
            ->filter(fn (mixed $tag): bool => is_string($tag) && filled($tag))
            ->map(fn (string $tag): string => mb_strtolower(trim($tag)))
            ->unique()
            ->values()
            ->all();
        $isFeatured = in_array('feature', $catalogTags, true);

        return [
            'type' => $type,
            'type_label' => match ($type) {
                'tour-activity' => 'Tour Activity',
                'daytrip' => 'Day Trip',
                'transfer' => 'Transfer',
            },
            'slug' => $product->slug,
            'title' => $product->title,
            'subtitle' => $this->subtitle($product),
            'description' => $description,
            'description_html' => $descriptionHtml,
            'image' => filled($product->thumbnail)
                ? MediaUrl::for($product->thumbnail)
                : null,
            'gallery' => $product instanceof AirportTransfer
                ? []
                : collect($product->gallery ?? [])
                    ->filter(fn (mixed $path): bool => is_string($path) && filled($path))
                    ->unique()
                    ->map(MediaUrl::for(...))
                    ->values()
                    ->all(),
            'price' => $price,
            'one_way_price' => $product instanceof AirportTransfer ? (string) $product->one_way_price : null,
            'return_price' => $product instanceof AirportTransfer ? (string) $product->return_price : null,
            'regular_price' => $regularPrice,
            'has_discount' => $pricingTiers !== [],
            'pricing_tiers' => $pricingTiers,
            'car_charter_enabled' => $product instanceof Daytrip && $product->car_charter_enabled,
            'car_charter_rates' => $product instanceof Daytrip && $product->car_charter_enabled
                ? collect($product->car_charter_rates ?? [])->sortBy('min_people')->values()->all()
                : [],
            'unit_label' => $product instanceof AirportTransfer ? 'per vehicle' : 'per person',
            'max_participants' => $product instanceof AirportTransfer ? max(1, (int) $product->max_passengers) : 30,
            'inclusions' => $product instanceof AirportTransfer ? [] : ($product->inclusions ?? []),
            'exclusions' => $product instanceof AirportTransfer ? [] : ($product->exclusions ?? []),
            'itinerary' => match (true) {
                $product instanceof Daytrip => $this->daytripItinerary($product),
                $product instanceof TourActivity => $this->activityItinerary($product),
                default => [],
            },
            'rating' => $rating,
            'review_count' => $reviewRequests->count(),
            'reviews' => $reviews,
            'destination_name' => filled($destinationName) ? (string) $destinationName : null,
            'regions' => $regions,
            'is_featured' => $isFeatured,
            'catalog_tags' => $catalogTags,
        ];
    }

    public function price(TourActivity|Daytrip|AirportTransfer $product): string
    {
        return $this->present($product, $this->type($product))['price'];
    }

    public function priceForParticipants(TourActivity|Daytrip|AirportTransfer $product, int $participants): string
    {
        if ((! $product instanceof Daytrip && ! $product instanceof TourActivity) || $participants < 1) {
            return $this->price($product);
        }

        $regularPriceInCents = $this->currencyConverter->toMinorUnits((string) $product->price);
        $matchingTier = collect($product->pricing_tiers ?? [])
            ->filter(fn (mixed $tier): bool => is_array($tier))
            ->filter(function (array $tier) use ($participants): bool {
                $minimum = (int) ($tier['min_people'] ?? 0);
                $maximum = (int) ($tier['max_people'] ?? 0);

                return $participants >= $minimum && $participants <= $maximum;
            })
            ->sortBy('min_people')
            ->first();

        $percentage = max(0, min(100, (float) ($matchingTier['discount_percentage'] ?? 0)));
        $discountedPriceInCents = intdiv(
            ($regularPriceInCents * (10000 - (int) round($percentage * 100))) + 5000,
            10000,
        );

        return $this->currencyConverter->fromMinorUnits($discountedPriceInCents);
    }

    public function carCharterPrice(Daytrip $daytrip, int $participants): ?string
    {
        $rate = collect($daytrip->car_charter_rates ?? [])
            ->sortBy('min_people')
            ->first(fn (array $rate): bool => $participants >= (int) $rate['min_people']
                && $participants <= (int) $rate['max_people']);

        return $rate === null ? null : $this->currencyConverter->fromMinorUnits(
            $this->currencyConverter->toMinorUnits((string) $rate['price']),
        );
    }

    public function type(TourActivity|Daytrip|AirportTransfer $product): string
    {
        return match (true) {
            $product instanceof TourActivity => 'tour-activity',
            $product instanceof Daytrip => 'daytrip',
            $product instanceof AirportTransfer => 'transfer',
        };
    }

    private function subtitle(TourActivity|Daytrip|AirportTransfer $product): string
    {
        if ($product instanceof TourActivity) {
            return collect([$product->destination?->name ?? $product->region?->name, $product->duration])->filter()->implode(' - ');
        }

        if ($product instanceof Daytrip) {
            return (string) $product->duration;
        }

        return (string) $product->vehicle_type;
    }

    /**
     * @return array<int, array{title: string, time: string|null, notes: string|null, images: array<int, string>}>
     */
    private function activityItinerary(TourActivity $activity): array
    {
        return collect($activity->itinerary ?? [])
            ->filter(fn (mixed $item): bool => is_array($item))
            ->map(fn (array $item): array => [
                'title' => trim((string) ($item['title'] ?? 'Activity')),
                'time' => filled($item['time'] ?? null) ? (string) $item['time'] : null,
                'notes' => filled($item['description'] ?? null) ? (string) $item['description'] : null,
                'images' => [],
            ])
            ->filter(fn (array $item): bool => $item['title'] !== '')
            ->values()
            ->all();
    }

    /**
     * @return array<int, array{title: string, time: string|null, notes: string|null, images: array<int, string>}>
     */
    private function daytripItinerary(Daytrip $daytrip): array
    {
        return $daytrip->items
            ->filter(fn (DaytripItem $item): bool => filled($item->title) || $item->itemable !== null)
            ->map(function (DaytripItem $item): array {
                $itemable = $item->itemable;

                return [
                    'title' => filled($item->title) ? $item->title : match (true) {
                        $itemable instanceof Destination => $itemable->name,
                        $itemable instanceof TourActivity => $itemable->title,
                        default => 'Item itinerary',
                    },
                    'time' => $item->time,
                    'notes' => $item->notes,
                    'images' => $itemable instanceof Destination || $itemable instanceof TourActivity
                        ? collect([$itemable->thumbnail])
                            ->concat($itemable->gallery ?? [])
                            ->filter(fn (mixed $path): bool => is_string($path) && filled($path))
                            ->unique()
                            ->map(MediaUrl::for(...))
                            ->values()
                            ->all()
                        : [],
                ];
            })
            ->values()
            ->all();
    }
}
