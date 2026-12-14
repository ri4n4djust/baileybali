<?php

namespace App\Models;

use App\Support\CleansUpMediaFiles;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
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
        'origin_region_id',
        'origin_place_id',
        'origin_latitude',
        'origin_longitude',
        'destination_area',
        'destination_region_id',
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
        'passenger_rates',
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
            'passenger_rates' => 'array',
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

    /**
     * @return array{one_way_price: string, return_price: string}|null
     */
    public function fareForPassengers(int $passengers): ?array
    {
        $rates = $this->passenger_rates ?? [];
        if (! is_array($rates) || Validator::make($rates, [
            '*' => ['required', 'array'],
            '*.min_passengers' => ['required', 'integer', 'between:1,255'],
            '*.max_passengers' => ['required', 'integer', 'between:1,255'],
            '*.one_way_price' => ['required', 'numeric', 'min:0', 'max:9999999999.99', 'decimal:0,2'],
            '*.return_price' => ['required', 'numeric', 'min:0', 'max:9999999999.99', 'decimal:0,2'],
        ])->fails()) {
            Log::error('Invalid passenger fares configured for airport transfer.', ['airport_transfer_id' => $this->getKey()]);

            return null;
        }

        foreach ($rates as $rate) {
            if ((int) $rate['min_passengers'] > (int) $rate['max_passengers']) {
                Log::error('Invalid passenger fare range configured for airport transfer.', ['airport_transfer_id' => $this->getKey()]);

                return null;
            }
        }

        $matches = collect($rates)
            ->filter(fn (array $rate): bool => (int) $rate['min_passengers'] <= $passengers
                && (int) $rate['max_passengers'] >= $passengers);

        if ($passengers >= 1 && $passengers <= $this->max_passengers) {
            $matches->push(['one_way_price' => $this->one_way_price, 'return_price' => $this->return_price]);
        }

        if ($matches->count() !== 1) {
            return null;
        }

        $rate = $matches->first();

        return [
            'one_way_price' => (string) $rate['one_way_price'],
            'return_price' => (string) $rate['return_price'],
        ];
    }

    public function originHotel(): BelongsTo
    {
        return $this->belongsTo(Hotel::class, 'origin_hotel_id');
    }

    public function originRegion(): BelongsTo
    {
        return $this->belongsTo(Region::class, 'origin_region_id');
    }

    public function destinationRegion(): BelongsTo
    {
        return $this->belongsTo(Region::class, 'destination_region_id');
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
