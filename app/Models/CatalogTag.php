<?php

namespace App\Models;

use Database\Factories\CatalogTagFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CatalogTag extends Model
{
    /** @use HasFactory<CatalogTagFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    protected static function booted(): void
    {
        static::deleted(function (CatalogTag $tag): void {
            foreach ([TourActivity::query(), Daytrip::query()] as $query) {
                $query->whereJsonContains('catalog_tags', $tag->slug)->eachById(function (TourActivity|Daytrip $product) use ($tag): void {
                    $product->catalog_tags = collect($product->catalog_tags ?? [])
                        ->reject(fn (mixed $slug): bool => $slug === $tag->slug)
                        ->values()
                        ->all();
                    $product->save();
                });
            }
        });
    }
}
