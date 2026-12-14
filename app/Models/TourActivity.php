<?php

namespace App\Models;

use App\Support\CleansUpMediaFiles;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Rankbeam\Seo\Traits\HasSEO;

class TourActivity extends Model
{
    use CleansUpMediaFiles;
    use HasSEO;

    protected $fillable = [
        'destination_id',
        'region_id',
        'title',
        'slug',
        'duration',
        'description',
        'price',
        'catalog_tags',
        'pricing_tiers',
        'inclusions',
        'exclusions',
        'itinerary',
        'thumbnail',
        'gallery',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'inclusions' => 'array',
            'exclusions' => 'array',
            'itinerary' => 'array',
            'gallery' => 'array',
            'price' => 'decimal:2',
            'catalog_tags' => 'array',
            'pricing_tiers' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function destination(): BelongsTo
    {
        return $this->belongsTo(Destination::class);
    }

    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class);
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(CatalogCategory::class, 'catalog_category_tour_activity');
    }
}
