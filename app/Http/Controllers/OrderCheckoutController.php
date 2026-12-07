<?php

namespace App\Http\Controllers;

use App\Models\AirportTransfer;
use App\Models\Daytrip;
use App\Models\Order;
use App\Models\TourActivity;
use App\Services\BookableProductCatalog;
use App\Services\BookingAlertDispatcher;
use App\Services\CurrencyConverter;
use App\Services\CustomerAccountProvisioner;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrderCheckoutController extends Controller
{
    public function create(
        Request $request,
        string $type,
        string $slug,
        BookableProductCatalog $catalog,
        CurrencyConverter $currencyConverter,
    ): View {
        abort_unless(in_array($type, ['tour-activity', 'daytrip'], true), 404);

        $bookable = $catalog->findActive($type, $slug);
        $product = $catalog->present($bookable, $type);
        $selection = $request->validate([
            'service_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'participants' => ['required', 'integer', 'min:1', 'max:'.$product['max_participants']],
            'booking_option' => ['nullable', 'in:daytrip,car_charter'],
        ]);
        $bookingOption = $selection['booking_option'] ?? 'daytrip';
        $this->validateBookingOption($bookable, $bookingOption);
        $currencyRates = $currencyConverter->rates();
        $participants = (int) $selection['participants'];
        $daytripTotal = $currencyConverter->fromMinorUnits(
            $currencyConverter->toMinorUnits($catalog->priceForParticipants($bookable, $participants)) * $participants,
        );
        $charterPrice = $bookable instanceof Daytrip && $bookable->car_charter_enabled
            ? $catalog->carCharterPrice($bookable, $participants)
            : null;

        $selection['booking_option'] = $bookingOption;

        return view('orders.checkout', [
            'product' => $product,
            'selection' => $selection,
            'total' => $bookingOption === 'car_charter' ? $charterPrice : $daytripTotal,
            'currencyRates' => $currencyRates,
            'usdIdrRate' => $currencyRates['IDR'],
        ]);
    }

    public function store(
        Request $request,
        string $type,
        string $slug,
        BookableProductCatalog $catalog,
        CurrencyConverter $currencyConverter,
        BookingAlertDispatcher $bookingAlerts,
    ): RedirectResponse {
        abort_unless(in_array($type, ['tour-activity', 'daytrip'], true), 404);

        $product = $catalog->findActive($type, $slug);

        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_email' => ['required', 'email', 'max:255'],
            'customer_phone' => ['required', 'string', 'max:40'],
            'service_date' => ['required', 'date', 'after_or_equal:today'],
            'participants' => ['required', 'integer', 'min:1', 'max:'.$catalog->present($product, $type)['max_participants']],
            'booking_option' => ['nullable', 'in:daytrip,car_charter'],
            'payment_option' => ['required', 'in:deposit,pay_later'],
            'customer_note' => ['nullable', 'string', 'max:2000'],
        ]);

        $bookingOption = $validated['booking_option'] ?? 'daytrip';
        $this->validateBookingOption($product, $bookingOption);
        $unitPrice = $bookingOption === 'car_charter' && $product instanceof Daytrip
            ? $catalog->carCharterPrice($product, (int) $validated['participants'])
            : $catalog->priceForParticipants($product, (int) $validated['participants']);
        if ($unitPrice === null && $validated['payment_option'] !== 'pay_later') {
            throw ValidationException::withMessages([
                'payment_option' => 'Pay later is required when the price is awaiting confirmation.',
            ]);
        }

        $quantity = $bookingOption === 'car_charter' ? 1 : (int) $validated['participants'];
        $unitPriceInCents = $unitPrice === null ? null : $currencyConverter->toMinorUnits($unitPrice);
        $totalAmountInCents = $unitPriceInCents === null ? null : $unitPriceInCents * $quantity;
        $depositAmountInCents = $totalAmountInCents === null ? null : intdiv(
            ($totalAmountInCents * Order::DEPOSIT_PERCENT) + 50,
            100,
        );

        $orderData = [
            'customer_id' => $request->user('customer')?->getAuthIdentifier(),
            'order_number' => 'BT-'.now()->format('ymd').'-'.Str::upper(Str::random(8)),
            'product_type' => $type,
            'product_id' => $product->getKey(),
            'product_name' => $product->title,
            'booking_option' => $type === 'daytrip' ? $bookingOption : null,
            'service_date' => $validated['service_date'],
            'participants' => (int) $validated['participants'],
            'quantity' => $quantity,
            'unit_price' => $unitPriceInCents === null ? null : $currencyConverter->fromMinorUnits($unitPriceInCents),
            'total_amount' => $totalAmountInCents === null ? null : $currencyConverter->fromMinorUnits($totalAmountInCents),
            'deposit_amount' => $depositAmountInCents === null ? null : $currencyConverter->fromMinorUnits($depositAmountInCents),
            'payment_option' => $validated['payment_option'],
            'customer_name' => $validated['customer_name'],
            'customer_email' => $validated['customer_email'],
            'customer_phone' => $validated['customer_phone'],
            'customer_note' => $validated['customer_note'] ?? null,
        ];

        $order = DB::transaction(function () use ($orderData, $bookingAlerts): Order {
            if ($orderData['customer_id'] === null) {
                app(CustomerAccountProvisioner::class)->provision(
                    $orderData['customer_name'],
                    $orderData['customer_email'],
                    $orderData['customer_phone'],
                );
            }
            $order = Order::query()->create($orderData);
            $bookingAlerts->dispatch('Order ('.$order->product_type.')', $order->order_number);

            return $order;
        });

        return redirect()
            ->route('orders.confirmation')
            ->with('order_confirmation_number', $order->order_number);
    }

    private function validateBookingOption(TourActivity|Daytrip|AirportTransfer $product, string $bookingOption): void
    {
        if ($bookingOption === 'car_charter' && (! $product instanceof Daytrip || ! $product->car_charter_enabled)) {
            throw ValidationException::withMessages([
                'booking_option' => 'Car charter is not available for this product.',
            ]);
        }
    }

    public function confirmation(Request $request, CurrencyConverter $currencyConverter): View|RedirectResponse
    {
        $orderNumber = $request->session()->get('order_confirmation_number');

        if (! is_string($orderNumber) || $orderNumber === '') {
            return redirect()->route('catalog.index');
        }

        $order = Order::query()
            ->where('order_number', $orderNumber)
            ->firstOrFail();
        $currencyRates = $currencyConverter->rates();

        return view('orders.confirmation', [
            'order' => $order,
            'currencyRates' => $currencyRates,
            'usdIdrRate' => $currencyRates['IDR'],
        ]);
    }
}
