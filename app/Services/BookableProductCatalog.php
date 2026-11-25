<?php

namespace App\Services;

use App\Models\AirportTransfer;
use App\Models\Daytrip;
use App\Models\DaytripItem;
use App\Models\Destination;
use App\Models\TourActivity;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

class BookableProductCatalog
{
    public function activeProducts(): Collection
    {
        return collect()
            ->concat(TourActivity::query()
                ->with('destination')
                ->where('is_active', true)
                ->orderBy('title')
                ->get()
                ->map(fn (TourActivity $product): array => $this->present($product, 'tour-activity')))
            ->concat(Daytrip::query()
                ->with('items.itemable')
                ->where('is_active', true)
                ->orderBy('title')
                ->get()
                ->map(fn (Daytrip $product): array => $this->present($product, 'daytrip')))
            ->concat(AirportTransfer::query()
                ->where('is_active', true)
                ->orderBy('title')
                ->get()
                ->map(fn (AirportTransfer $product): array => $this->present($product, 'transfer')))
            ->values();
    }

    public function findActive(string $type, string $slug): TourActivity|Daytrip|AirportTransfer
    {
        return match ($type) {
            'tour-activity' => TourActivity::query()
                ->with('destination')
                ->where('is_active', true)
                ->where('slug', $slug)
                ->firstOrFail(),
            'daytrip' => Daytrip::query()
                ->with('items.itemable')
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
     *     image: string|null,
     *     price: int,
     *     one_way_price: int|null,
     *     return_price: int|null,
     *     regular_price: int,
     *     has_discount: bool,
     *     unit_label: string,
     *     max_participants: int,
     *     inclusions: array,
     *     exclusions: array,
     *     itinerary: array
     * }
     */
    public function present(TourActivity|Daytrip|AirportTransfer $product, string $type): array
    {
        $regularPrice = (int) ($product instanceof AirportTransfer ? $product->one_way_price : $product->price);
        $discountPrice = $product instanceof AirportTransfer ? null : $product->discount_price;
        $price = filled($discountPrice) && (int) $discountPrice > 0 && (int) $discountPrice < $regularPrice
            ? (int) $discountPrice
            : $regularPrice;
        $description = trim(preg_replace('/\s+/', ' ', strip_tags((string) $product->description)) ?? '');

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
            'image' => filled($product->thumbnail) ? Storage::disk('public')->url($product->thumbnail) : null,
            'price' => $price,
            'one_way_price' => $product instanceof AirportTransfer ? (int) $product->one_way_price : null,
            'return_price' => $product instanceof AirportTransfer ? (int) $product->return_price : null,
            'regular_price' => $regularPrice,
            'has_discount' => $price < $regularPrice,
            'unit_label' => $product instanceof AirportTransfer ? 'per vehicle' : 'per person',
            'max_participants' => $product instanceof AirportTransfer ? max(1, (int) $product->max_passengers) : 30,
            'inclusions' => $product instanceof AirportTransfer ? [] : ($product->inclusions ?? []),
            'exclusions' => $product instanceof AirportTransfer ? [] : ($product->exclusions ?? []),
            'itinerary' => $product instanceof Daytrip ? $this->daytripItinerary($product) : [],
        ];
    }

    public function price(TourActivity|Daytrip|AirportTransfer $product): int
    {
        return $this->present($product, $this->type($product))['price'];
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
            return collect([$product->destination?->name, $product->duration])->filter()->implode(' - ');
        }

        if ($product instanceof Daytrip) {
            return (string) $product->duration;
        }

        return (string) $product->vehicle_type;
    }

    /**
     * @return array<int, array{title: string, time: string|null, notes: string|null}>
     */
    private function daytripItinerary(Daytrip $daytrip): array
    {
        return $daytrip->items
            ->filter(fn (DaytripItem $item): bool => $item->itemable !== null)
            ->map(function (DaytripItem $item): array {
                $itemable = $item->itemable;

                return [
                    'title' => match (true) {
                        $itemable instanceof Destination => $itemable->name,
                        $itemable instanceof TourActivity => $itemable->title,
                        default => 'Item itinerary',
                    },
                    'time' => $item->time,
                    'notes' => $item->notes,
                ];
            })
            ->values()
            ->all();
    }
}
