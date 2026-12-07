<?php

namespace App\Http\Controllers;

use App\Models\AirportTransferBooking;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class BookingTrackingController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $data = $request->validateWithBag('tracking', [
            'tracking_number' => ['required', 'string', 'max:255'],
            'tracking_email' => ['required', 'email', 'max:255'],
        ]);

        $number = trim($data['tracking_number']);
        $email = mb_strtolower(trim($data['tracking_email']));

        $order = Order::query()
            ->where('order_number', $number)
            ->whereRaw('LOWER(customer_email) = ?', [$email])
            ->first(['product_name', 'service_date', 'order_status']);

        $trackingResult = null;
        if ($order) {
            $trackingResult = [
                'service' => $order->product_name,
                'date' => $order->service_date->format('d M Y'),
                'status' => Order::ORDER_STATUSES[$order->order_status] ?? $order->order_status,
            ];
        } else {
            $transfer = AirportTransferBooking::query()
                ->where('booking_number', $number)
                ->whereRaw('LOWER(customer_email) = ?', [$email])
                ->first(['transfer_name', 'service_date', 'status']);

            if ($transfer) {
                $trackingResult = [
                    'service' => $transfer->transfer_name,
                    'date' => $transfer->service_date->format('d M Y'),
                    'status' => AirportTransferBooking::STATUSES[$transfer->status] ?? $transfer->status,
                ];
            }
        }

        return response()->view('customer.login', [
            'trackingSearched' => true,
            'trackingResult' => $trackingResult,
        ])->header('Cache-Control', 'private, no-store');
    }
}
