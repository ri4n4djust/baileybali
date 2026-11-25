<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Rankbeam\Seo\Traits\HasSEO;

class Daytrip extends Model
{
    use HasSEO;

    protected $fillable = [
        'title',
        'slug',
        'duration',
        'description',
        'price',
        'discount_price',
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
            'discount_price' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(DaytripItem::class)->orderBy('sort_order');
    }
}
