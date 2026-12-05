<?php

namespace App\Services;

use App\Models\AirportTransferBooking;
use App\Models\Order;
use RuntimeException;

class BookingAlertMessage
{
    /**
     * @return array<int, string>
     */
    public function lines(string $type, string $number): array
    {
        if ($type === 'Transfer') {
            $booking = AirportTransferBooking::query()->where('booking_number', $number)->firstOrFail();
            $lines = [
                'New transfer booking',
                'Reference: '.$booking->booking_number,
                'Transfer: '.$booking->transfer_name,
                'Route: '.$booking->origin.' to '.$booking->destination,
                'Date: '.$booking->service_date->format('d M Y').' '.substr($booking->service_time, 0, 5),
                'Passengers: '.$booking->passengers,
                'Journey: '.(AirportTransferBooking::JOURNEY_TYPES[$booking->journey_type] ?? $booking->journey_type),
            ];

            if ($booking->return_date !== null) {
                $lines[] = 'Return: '.$booking->return_date->format('d M Y').' '.substr($booking->return_time ?? '', 0, 5);
            }

            $lines[] = 'Price per vehicle: USD '.$booking->unit_price;
            $lines[] = 'Flight: '.($booking->flight_number ?? '-');
            $lines[] = 'Status: '.(AirportTransferBooking::STATUSES[$booking->status] ?? $booking->status);
        } elseif (str_starts_with($type, 'Order (')) {
            $booking = Order::query()->where('order_number', $number)->firstOrFail();
            $lines = [
                'New order',
                'Reference: '.$booking->order_number,
                'Type: '.(Order::PRODUCT_TYPE_LABELS[$booking->product_type] ?? $booking->product_type),
                'Product: '.$booking->product_name,
                'Date: '.$booking->service_date->format('d M Y'),
                'Travelers: '.$booking->participants,
            ];

            if ($booking->booking_option !== null) {
                $lines[] = 'Booking option: '.(Order::BOOKING_OPTIONS[$booking->booking_option] ?? $booking->booking_option);
            }
            if ($booking->booking_option === 'car_charter') {
                $lines[] = 'Includes: car, driver, fuel, and mineral water; excludes entrance tickets and activities. Follows the day trip itinerary.';
            }
            $lines[] = $booking->total_amount === null ? 'Total: awaiting confirmation' : 'Total: USD '.$booking->total_amount;
            $lines[] = 'Payment option: '.(Order::PAYMENT_OPTIONS[$booking->payment_option] ?? $booking->payment_option);

            if ($booking->payment_option === 'deposit') {
                $lines[] = 'Deposit: USD '.$booking->deposit_amount;
            }

            $lines[] = 'Booking status: '.(Order::ORDER_STATUSES[$booking->order_status] ?? $booking->order_status);
            $lines[] = 'Payment status: '.(Order::PAYMENT_STATUSES[$booking->payment_status] ?? $booking->payment_status);
        } else {
            throw new RuntimeException('Unsupported booking alert type.');
        }

        $lines[] = 'Customer: '.$booking->customer_name;
        $lines[] = 'Email: '.($booking->customer_email ?? '-');
        $lines[] = 'Phone: '.$booking->customer_phone;
        $lines[] = 'Note: '.($booking->customer_note ?? '-');

        return $lines;
    }
}
