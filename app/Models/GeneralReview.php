<?php

namespace App\Models;

use Database\Factories\GeneralReviewFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GeneralReview extends Model
{
    /** @use HasFactory<GeneralReviewFactory> */
    use HasFactory;

    protected $fillable = ['name', 'rating', 'comment'];

    protected function casts(): array
    {
        return ['rating' => 'integer'];
    }
}
