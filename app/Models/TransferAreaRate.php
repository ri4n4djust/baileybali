<?php

namespace App\Models;

use Database\Factories\TransferAreaRateFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TransferAreaRate extends Model
{
    /** @use HasFactory<TransferAreaRateFactory> */
    use HasFactory;

    protected $fillable = [
        'transfer_type',
        'origin_area',
        'destination_area',
        'one_way_price',
        'return_price',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'one_way_price' => 'decimal:2',
            'return_price' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public static function transferTypeOptions(): array
    {
        return AirportTransfer::transferTypeOptions();
    }
}
