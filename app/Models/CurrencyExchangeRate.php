<?php

namespace App\Models;

use Database\Factories\CurrencyExchangeRateFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CurrencyExchangeRate extends Model
{
    /** @use HasFactory<CurrencyExchangeRateFactory> */
    use HasFactory;

    public const USD_TO_IDR = [
        'base_currency' => 'USD',
        'quote_currency' => 'IDR',
    ];

    public const USD_TO_AUD = [
        'base_currency' => 'USD',
        'quote_currency' => 'AUD',
    ];

    public const USD_TO_SGD = [
        'base_currency' => 'USD',
        'quote_currency' => 'SGD',
    ];

    protected $fillable = [
        'base_currency',
        'quote_currency',
        'rate',
    ];

    protected function casts(): array
    {
        return [
            'rate' => 'decimal:6',
        ];
    }
}
