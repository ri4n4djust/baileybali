<?php

namespace App\Models;

use App\Support\CleansUpMediaFiles;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Rankbeam\Seo\Traits\HasSEO;

class Daytrip extends Model
{
    use CleansUpMediaFiles;
    use HasSEO;

    protected $fillable = [
        'title',
        'slug',
        'duration',
        'description',
        'price',
        'pricing_tiers',
        'car_charter_enabled',
        'car_charter_rates',
        'inclusions',
        'exclusions',
        'thumbnail',
        'gallery',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'inclusions' => 'array',
            'exclusions' => 'array',
            'gallery' => 'array',
            'price' => 'decimal:2',
            'pricing_tiers' => 'array',
            'car_charter_enabled' => 'boolean',
            'car_charter_rates' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(DaytripItem::class)->orderBy('sort_order');
    }
}
