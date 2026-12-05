<?php

namespace App\Models;

use App\Support\CleansUpMediaFiles;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Rankbeam\Seo\Traits\HasSEO;

class AirportTransfer extends Model
{
    use CleansUpMediaFiles;
    use HasSEO;

    public const TYPE_AIRPORT_PICKUP = 'airport_pickup';

    public const TYPE_AIRPORT_DROPOFF = 'airport_dropoff';

    public const TYPE_HOTEL_TO_HOTEL = 'hotel_to_hotel';

    protected $fillable = [
        'title',
        'slug',
        'transfer_type',
        'origin',
        'origin_place_id',
        'origin_latitude',
        'origin_longitude',
        'destination_area',
        'destination_place_id',
        'destination_latitude',
        'destination_longitude',
        'origin_hotel_id',
        'destination_hotel_id',
        'vehicle_type',
        'max_passengers',
        'max_luggage',
        'one_way_price',
        'return_price',
        'description',
        'thumbnail',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'max_passengers' => 'integer',
            'max_luggage' => 'integer',
            'origin_latitude' => 'decimal:7',
            'origin_longitude' => 'decimal:7',
            'destination_latitude' => 'decimal:7',
            'destination_longitude' => 'decimal:7',
            'one_way_price' => 'decimal:2',
            'return_price' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function transferTypeOptions(): array
    {
        return [
            self::TYPE_AIRPORT_PICKUP => 'Airport Pickup',
            self::TYPE_AIRPORT_DROPOFF => 'Airport Drop-off',
            self::TYPE_HOTEL_TO_HOTEL => 'Hotel to Hotel',
        ];
    }

    public function originHotel(): BelongsTo
    {
        return $this->belongsTo(Hotel::class, 'origin_hotel_id');
    }

    public function destinationHotel(): BelongsTo
    {
        return $this->belongsTo(Hotel::class, 'destination_hotel_id');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(AirportTransferBooking::class);
    }
}
