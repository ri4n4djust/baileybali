<?php

namespace App\Models;

use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory;

    public const DEPOSIT_PERCENT = 30;

    public const BOOKING_OPTIONS = [
        'daytrip' => 'Day Trip',
        'car_charter' => 'Car Charter Only',
    ];

    public const PRODUCT_TYPE_LABELS = [
        'tour-activity' => 'Tour Activity',
        'daytrip' => 'Day Trip',
        'transfer' => 'Transfer',
    ];

    public const PAYMENT_OPTIONS = [
        'deposit' => '30% deposit',
        'pay_later' => 'Pay later',
    ];

    public const ORDER_STATUSES = [
        'pending' => 'Awaiting confirmation',
        'confirmed' => 'Confirmed',
        'completed' => 'Completed',
        'cancelled' => 'Cancelled',
    ];

    public const PAYMENT_STATUSES = [
        'unpaid' => 'Unpaid',
        'partially_paid' => 'Partially paid',
        'paid' => 'Paid',
        'refunded' => 'Refunded',
    ];

    protected $fillable = [
        'customer_id',
        'order_number',
        'product_type',
        'product_id',
        'product_name',
        'booking_option',
        'service_date',
        'participants',
        'quantity',
        'unit_price',
        'total_amount',
        'deposit_amount',
        'payment_option',
        'order_status',
        'payment_status',
        'customer_name',
        'customer_email',
        'customer_phone',
        'customer_note',
        'admin_note',
    ];

    protected function casts(): array
    {
        return [
            'service_date' => 'date',
            'participants' => 'integer',
            'quantity' => 'integer',
            'unit_price' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'deposit_amount' => 'decimal:2',
        ];
    }

    public function reviewRequests(): HasMany
    {
        return $this->hasMany(ReviewRequest::class);
    }
}
