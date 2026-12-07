<div>
    <!-- Waste no more time arguing what a good man should be, be one. - Marcus Aurelius -->
</div>
@extends('layouts.storefront')

@section('title', 'Booking received | '.config('app.name'))

@section('content')
    <section class="mx-auto max-w-3xl px-5 py-16 lg:px-8 lg:py-24">
        <div class="rounded-3xl border border-stone-200 bg-white p-7 shadow-lg sm:p-10">
            <div class="flex h-14 w-14 items-center justify-center rounded-full bg-emerald-100 text-sm font-black text-emerald-800">OK</div>
            <p class="mt-6 text-sm font-bold uppercase tracking-[0.2em] text-emerald-800">Booking received</p>
            <h1 class="mt-2 text-3xl font-black tracking-tight sm:text-4xl">Thank you, {{ $order->customer_name }}.</h1>
            <p class="mt-4 leading-7 text-slate-600">Our team will contact you to confirm availability and trip details.</p>

            <dl class="mt-8 grid gap-4 rounded-2xl bg-stone-50 p-5 sm:grid-cols-2">
                <div>
                    <dt class="text-xs font-bold uppercase tracking-wide text-slate-500">Booking number</dt>
                    <dd class="mt-1 font-black text-slate-900">{{ $order->order_number }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-bold uppercase tracking-wide text-slate-500">Product</dt>
                    <dd class="mt-1 font-bold">{{ $order->product_name }}</dd>
                </div>
                @if ($order->booking_option)
                    <div>
                        <dt class="text-xs font-bold uppercase tracking-wide text-slate-500">Booking option</dt>
                        <dd class="mt-1 font-bold">{{ \App\Models\Order::BOOKING_OPTIONS[$order->booking_option] }}</dd>
                    </div>
                @endif
                <div>
                    <dt class="text-xs font-bold uppercase tracking-wide text-slate-500">Service date</dt>
                    <dd class="mt-1 font-bold">{{ $order->service_date->format('d M Y') }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-bold uppercase tracking-wide text-slate-500">Participants / passengers</dt>
                    <dd class="mt-1 font-bold">{{ $order->participants }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-bold uppercase tracking-wide text-slate-500">Total</dt>
                    <dd class="mt-1 font-black">@if ($order->total_amount !== null)<x-price :amount="$order->total_amount" :rate="$usdIdrRate" />@else Price to be confirmed by our team @endif</dd>
                </div>
                <div>
                    <dt class="text-xs font-bold uppercase tracking-wide text-slate-500">Payment option</dt>
                    <dd class="mt-1 font-bold">{{ \App\Models\Order::PAYMENT_OPTIONS[$order->payment_option] }}</dd>
                </div>
                @if ($order->payment_option === 'deposit')
                    <div class="sm:col-span-2">
                        <dt class="text-xs font-bold uppercase tracking-wide text-slate-500">30% deposit due</dt>
                        <dd class="mt-1 text-xl font-black text-emerald-900"><x-price :amount="$order->deposit_amount" :rate="$usdIdrRate" /></dd>
                    </div>
                @endif
            </dl>

            <div class="mt-6 rounded-2xl border border-amber-200 bg-amber-50 p-5 text-sm leading-6 text-amber-950">
                @if ($order->payment_option === 'deposit')
                    No payment has been processed. Our team will send deposit payment instructions after confirming your booking.
                @else
                    No upfront payment is required. Our team will contact you to arrange payment.
                @endif
                Online gateway payments are not enabled yet.
            </div>

            @guest('customer')
                <p class="mt-6 text-sm text-slate-600">Use your booking email to <a class="font-semibold text-emerald-800 underline" href="{{ route('customer.password.request') }}">set your account password</a>. After signing in, you can add this booking to your account using its booking number.</p>
            @endguest

            <a href="{{ route('catalog.index') }}" class="mt-8 inline-flex rounded-full bg-emerald-900 px-6 py-3 font-bold text-white transition hover:bg-emerald-800">Back to catalog</a>
        </div>
    </section>
@endsection
