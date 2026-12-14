<?php

namespace App\Models;

use App\Support\CleansUpMediaFiles;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Rankbeam\Seo\Traits\HasSEO;

class Destination extends Model
{
    use CleansUpMediaFiles;
    use HasSEO;

    protected $fillable = [
        'name',
        'slug',
        'region_id',
        'short_description',
        'description',
        'thumbnail',
        'gallery',
        'is_featured',
        'is_active',
    ];

    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class);
    }

    protected function casts(): array
    {
        return [
            'gallery' => 'array',
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
        ];
    }
}
