<?php

namespace App\Models;

use App\Support\CleansUpMediaFiles;
use Database\Factories\RegionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Region extends Model
{
    use CleansUpMediaFiles;

    /** @use HasFactory<RegionFactory> */
    use HasFactory;

    protected $fillable = ['name', 'thumbnail', 'is_popular'];

    protected function casts(): array
    {
        return [
            'is_popular' => 'boolean',
        ];
    }

    public function destinations(): HasMany
    {
        return $this->hasMany(Destination::class);
    }

    public function tourActivities(): HasMany
    {
        return $this->hasMany(TourActivity::class);
    }
}
