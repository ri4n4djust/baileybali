<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class DaytripItem extends Model
{
    protected $fillable = [
        'daytrip_id',
        'itemable_type',
        'itemable_id',
        'title',
        'sort_order',
        'time',
        'notes',
    ];

    public function daytrip(): BelongsTo
    {
        return $this->belongsTo(Daytrip::class);
    }

    public function itemable(): MorphTo
    {
        return $this->morphTo();
    }
}
