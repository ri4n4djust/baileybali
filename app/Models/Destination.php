<?php

namespace App\Models;

use App\Support\CleansUpMediaFiles;
use Illuminate\Database\Eloquent\Model;
use Rankbeam\Seo\Traits\HasSEO;

class Destination extends Model
{
    use CleansUpMediaFiles;
    use HasSEO;

    protected $fillable = [
        'name',
        'slug',
        'region',
        'short_description',
        'description',
        'thumbnail',
        'gallery',
        'is_featured',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'gallery' => 'array',
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
        ];
    }
}
