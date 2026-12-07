@extends('layouts.storefront')

@section('title', 'Transfer booking received | '.config('app.name'))

@section('content')
    <section class="mx-auto max-w-3xl px-5 py-16 lg:px-8 lg:py-24">
        <div class="rounded-3xl border border-stone-200 bg-white p-7 shadow-lg sm:p-10">
            <div class="flex h-14 w-14 items-center justify-center rounded-full bg-emerald-100 text-sm font-black text-emerald-800">OK</div>
            <p class="mt-6 text-sm font-bold uppercase tracking-[0.2em] text-emerald-800">Transfer request received</p>
            <h1 class="mt-2 text-3xl font-black tracking-tight sm:text-4xl">Thank you, {{ $booking->customer_name }}.</h1>
            <p class="mt-4 leading-7 text-slate-600">Our team will contact you to confirm your transfer details.</p>

            <dl class="mt-8 grid gap-4 rounded-2xl bg-stone-50 p-5 sm:grid-cols-2">
                <div>
                    <dt class="text-xs font-bold uppercase tracking-wide text-slate-500">Booking number</dt>
                    <dd class="mt-1 font-black text-slate-900">{{ $booking->booking_number }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-bold uppercase tracking-wide text-slate-500">Transfer</dt>
                    <dd class="mt-1 font-bold">{{ $booking->transfer_name }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-bold uppercase tracking-wide text-slate-500">Route</dt>
                    <dd class="mt-1 font-bold">{{ $booking->origin }} &rarr; {{ $booking->destination }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-bold uppercase tracking-wide text-slate-500">Transfer route</dt>
                    <dd class="mt-1 font-bold">{{ $booking->origin_area }} &rarr; {{ $booking->destination_area }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-bold uppercase tracking-wide text-slate-500">Transfer date and time</dt>
                    <dd class="mt-1 font-bold">{{ $booking->service_date->format('d M Y') }} at {{ substr($booking->service_time, 0, 5) }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-bold uppercase tracking-wide text-slate-500">Passengers</dt>
                    <dd class="mt-1 font-bold">{{ $booking->passengers }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-bold uppercase tracking-wide text-slate-500">Journey type</dt>
                    <dd class="mt-1 font-bold">{{ \App\Models\AirportTransferBooking::JOURNEY_TYPES[$booking->journey_type] ?? $booking->journey_type }}</dd>
                </div>
                @if ($booking->journey_type === \App\Models\AirportTransferBooking::JOURNEY_RETURN)
                    <div>
                        <dt class="text-xs font-bold uppercase tracking-wide text-slate-500">Return date and time</dt>
                        <dd class="mt-1 font-bold">{{ $booking->return_date->format('d M Y') }} at {{ substr($booking->return_time, 0, 5) }}</dd>
                    </div>
                @endif
                <div>
                    <dt class="text-xs font-bold uppercase tracking-wide text-slate-500">Selected fare per vehicle</dt>
                    <dd class="mt-1 font-black"><x-price :amount="$booking->unit_price" :rate="$usdIdrRate" /></dd>
                </div>
            </dl>

            @guest('customer')
                <p class="mt-6 text-sm text-slate-600">Use your booking email to <a class="font-semibold text-emerald-800 underline" href="{{ route('customer.password.request') }}">set your account password</a>. After signing in, you can add this booking to your account using its booking number.</p>
            @endguest

            <a href="{{ route('transfers.index') }}" class="mt-8 inline-flex rounded-full bg-emerald-900 px-6 py-3 font-bold text-white transition hover:bg-emerald-800">Browse transfers</a>
        </div>
    </section>
@endsection
