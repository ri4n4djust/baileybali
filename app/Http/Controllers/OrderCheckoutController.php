<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\BookableProductCatalog;
use App\Services\BookingAlertDispatcher;
use App\Services\CurrencyConverter;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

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

        $product = $catalog->present($catalog->findActive($type, $slug), $type);
        $selection = $request->validate([
            'service_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'participants' => ['required', 'integer', 'min:1', 'max:'.$product['max_participants']],
        ]);
        $currencyRates = $currencyConverter->rates();
        $unitPrice = $catalog->priceForParticipants(
            $catalog->findActive($type, $slug),
            (int) $selection['participants'],
        );

        return view('orders.checkout', [
            'product' => $product,
            'selection' => $selection,
            'total' => $currencyConverter->fromMinorUnits(
                $currencyConverter->toMinorUnits($unitPrice) * (int) $selection['participants'],
            ),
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
            'customer_email' => ['nullable', 'email', 'max:255'],
            'customer_phone' => ['required', 'string', 'max:40'],
            'service_date' => ['required', 'date', 'after_or_equal:today'],
            'participants' => ['required', 'integer', 'min:1', 'max:'.$catalog->present($product, $type)['max_participants']],
            'payment_option' => ['required', 'in:deposit,pay_later'],
            'customer_note' => ['nullable', 'string', 'max:2000'],
        ]);

        $unitPrice = $catalog->priceForParticipants(
            $product,
            (int) $validated['participants'],
        );
        $unitPriceInCents = $currencyConverter->toMinorUnits($unitPrice);
        $quantity = $type === 'transfer' ? 1 : (int) $validated['participants'];
        $totalAmountInCents = $unitPriceInCents * $quantity;
        $depositAmountInCents = intdiv(
            ($totalAmountInCents * Order::DEPOSIT_PERCENT) + 50,
            100,
        );

        $orderData = [
            'order_number' => 'BT-'.now()->format('ymd').'-'.Str::upper(Str::random(8)),
            'product_type' => $type,
            'product_id' => $product->getKey(),
            'product_name' => $product->title,
            'service_date' => $validated['service_date'],
            'participants' => (int) $validated['participants'],
            'quantity' => $quantity,
            'unit_price' => $currencyConverter->fromMinorUnits($unitPriceInCents),
            'total_amount' => $currencyConverter->fromMinorUnits($totalAmountInCents),
            'deposit_amount' => $currencyConverter->fromMinorUnits($depositAmountInCents),
            'payment_option' => $validated['payment_option'],
            'customer_name' => $validated['customer_name'],
            'customer_email' => $validated['customer_email'] ?? null,
            'customer_phone' => $validated['customer_phone'],
            'customer_note' => $validated['customer_note'] ?? null,
        ];

        $order = DB::transaction(function () use ($orderData, $bookingAlerts): Order {
            $order = Order::query()->create($orderData);
            $bookingAlerts->dispatch('Order ('.$order->product_type.')', $order->order_number);

            return $order;
        });

        return redirect()
            ->route('orders.confirmation')
            ->with('order_confirmation_number', $order->order_number);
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
