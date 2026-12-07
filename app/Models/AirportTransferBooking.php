<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AirportTransferBooking extends Model
{
    public const JOURNEY_ONE_WAY = 'one_way';

    public const JOURNEY_RETURN = 'return';

    public const JOURNEY_TYPES = [
        self::JOURNEY_ONE_WAY => 'One way',
        self::JOURNEY_RETURN => 'Return',
    ];

    public const STATUSES = [
        'pending' => 'Awaiting confirmation',
        'confirmed' => 'Confirmed',
        'completed' => 'Completed',
        'cancelled' => 'Cancelled',
    ];

    protected $fillable = [
        'customer_id',
        'booking_number',
        'airport_transfer_id',
        'transfer_area_rate_id',
        'transfer_name',
        'transfer_type',
        'journey_type',
        'origin',
        'origin_area',
        'origin_place_id',
        'origin_latitude',
        'origin_longitude',
        'destination',
        'destination_area',
        'destination_place_id',
        'destination_latitude',
        'destination_longitude',
        'vehicle_type',
        'service_date',
        'service_time',
        'return_date',
        'return_time',
        'passengers',
        'unit_price',
        'flight_number',
        'customer_name',
        'customer_email',
        'customer_phone',
        'customer_note',
        'status',
        'admin_note',
    ];

    protected function casts(): array
    {
        return [
            'service_date' => 'date',
            'return_date' => 'date',
            'origin_latitude' => 'decimal:7',
            'origin_longitude' => 'decimal:7',
            'destination_latitude' => 'decimal:7',
            'destination_longitude' => 'decimal:7',
            'passengers' => 'integer',
            'unit_price' => 'decimal:2',
        ];
    }

    public function airportTransfer(): BelongsTo
    {
        return $this->belongsTo(AirportTransfer::class);
    }

    public function areaRate(): BelongsTo
    {
        return $this->belongsTo(TransferAreaRate::class, 'transfer_area_rate_id');
    }
}
