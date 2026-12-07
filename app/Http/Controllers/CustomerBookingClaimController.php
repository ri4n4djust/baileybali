<?php

namespace App\Http\Controllers;

use App\Models\AirportTransferBooking;
use App\Models\Order;
use App\Notifications\BookingClaimLink;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;

class CustomerBookingClaimController extends Controller
{
    public function request(Request $request): RedirectResponse
    {
        $data = $request->validate(['number' => ['required', 'string', 'max:255']]);
        abort_if(in_array(config('mail.mailers.'.config('mail.default').'.transport'), ['log', 'array'], true), 503, 'Email delivery is not configured.');
        $booking = Order::where('order_number', $data['number'])->first();
        $type = 'order';
        if (! $booking) {
            $booking = AirportTransferBooking::where('booking_number', $data['number'])->first();
            $type = 'transfer';
        }

        if ($booking && $booking->customer_id === null && $booking->customer_email) {
            $path = URL::temporarySignedRoute('customer.claim.show', now()->addMinutes(30), [
                'type' => $type,
                'id' => $booking->id,
                'customer' => $request->user('customer')->id,
                'email_hash' => hash_hmac('sha256', $booking->customer_email, config('app.key')),
            ], absolute: false);
            $url = rtrim(config('app.url'), '/').$path;
            Notification::route('mail', $booking->customer_email)->notify(new BookingClaimLink($url));
        }

        return back()->with('status', 'If an eligible booking has an email address, a confirmation link has been sent to it.');
    }

    public function show(Request $request, string $type, int $id): View
    {
        $this->checkClaim($request, $type, $id);

        return view('customer.claim');
    }

    public function confirm(Request $request, string $type, int $id): RedirectResponse
    {
        $booking = $this->checkClaim($request, $type, $id);
        $updated = $booking->newQuery()->whereKey($id)->whereNull('customer_id')
            ->where('customer_email', $booking->customer_email)
            ->update(['customer_id' => $request->user('customer')->id]);
        abort_unless($updated === 1, 410);

        return redirect()->route('customer.account')->with('status', 'Your booking has been added.');
    }

    private function checkClaim(Request $request, string $type, int $id): Order|AirportTransferBooking
    {
        abort_unless((string) $request->query('customer') === (string) $request->user('customer')->id, 403);
        $booking = match ($type) {
            'order' => Order::findOrFail($id),
            'transfer' => AirportTransferBooking::findOrFail($id),
            default => abort(404),
        };
        abort_unless($booking->customer_id === null && $booking->customer_email && hash_equals(hash_hmac('sha256', $booking->customer_email, config('app.key')), (string) $request->query('email_hash')), 410);

        return $booking;
    }
}
