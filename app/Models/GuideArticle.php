<?php

namespace App\Models;

use App\Support\CleansUpMediaFiles;
use App\Support\MediaUrl;
use Database\Factories\GuideArticleFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Rankbeam\Seo\Traits\HasSEO;

class GuideArticle extends Model
{
    use CleansUpMediaFiles;

    /** @use HasFactory<GuideArticleFactory> */
    use HasFactory;

    use HasSEO;

    protected $fillable = [
        'title',
        'slug',
        'excerpt',
        'body',
        'thumbnail',
        'gallery',
        'is_published',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
            'published_at' => 'datetime',
            'gallery' => 'array',
        ];
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query
            ->where('is_published', true)
            ->where(function (Builder $query): void {
                $query->whereNull('published_at')
                    ->orWhere('published_at', '<=', now());
            });
    }

    public function getUrlForSEO(): string
    {
        return route('bali-now.show', ['article' => $this->slug]);
    }

    public function getSEOImage(): ?string
    {
        return filled($this->thumbnail)
            ? MediaUrl::for($this->thumbnail)
            : null;
    }

    /**
     * @return array<int, string>
     */
    public function getSEOContentFields(): array
    {
        return [
            'title',
            'excerpt',
            'body',
            'thumbnail',
        ];
    }
}
