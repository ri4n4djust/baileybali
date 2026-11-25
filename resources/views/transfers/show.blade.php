@extends('layouts.storefront')

@section('title', $product['title'].' | '.config('app.name'))
@section('meta_description', $product['description'] ?: 'Book '.$product['title'].' in Bali.')

@section('content')
    <div class="mx-auto max-w-7xl px-5 py-8 lg:px-8">
        <a href="{{ route('transfers.index') }}" class="text-sm font-bold text-emerald-800 hover:text-emerald-950">&larr; Back to transfers</a>
    </div>

    <section class="mx-auto grid max-w-7xl gap-10 px-5 pb-12 lg:grid-cols-[1fr_0.8fr] lg:px-8">
        <div>
            @if ($product['image'])
                <img src="{{ $product['image'] }}" alt="{{ $product['title'] }}" class="h-80 w-full rounded-3xl object-cover sm:h-[28rem]">
            @else
                <div class="flex h-80 items-end rounded-3xl bg-gradient-to-br from-emerald-800 via-teal-700 to-amber-500 p-8 sm:h-[28rem]">
                    <span class="text-4xl font-black text-white">{{ $transferTypeLabel }}</span>
                </div>
            @endif
            <div class="mt-8">
                <span class="rounded-full bg-emerald-100 px-3 py-1 text-xs font-bold uppercase tracking-wide text-emerald-900">{{ $transferTypeLabel }}</span>
                <h1 class="mt-4 text-3xl font-black leading-tight tracking-tight sm:text-5xl">{{ $product['title'] }}</h1>
                <p class="mt-3 text-lg text-slate-500">{{ $transfer->origin }} &rarr; {{ $transfer->destination_area }}</p>
                <div class="mt-6 grid gap-3 sm:grid-cols-2">
                    <div class="rounded-2xl bg-white p-4 shadow-sm">
                        <p class="text-xs font-bold uppercase tracking-wide text-slate-500">One-way</p>
                        <p class="mt-1 text-xl font-black text-emerald-900">IDR {{ number_format($product['one_way_price'], 0, '.', ',') }}</p>
                        <span class="text-xs text-slate-500">per vehicle</span>
                    </div>
                    <div class="rounded-2xl bg-white p-4 shadow-sm">
                        <p class="text-xs font-bold uppercase tracking-wide text-slate-500">Return</p>
                        <p class="mt-1 text-xl font-black text-emerald-900">IDR {{ number_format($product['return_price'], 0, '.', ',') }}</p>
                        <span class="text-xs text-slate-500">per vehicle</span>
                    </div>
                </div>
                <dl class="mt-7 grid gap-3 rounded-2xl bg-white p-5 shadow-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-xs font-bold uppercase tracking-wide text-slate-500">Vehicle</dt>
                        <dd class="mt-1 font-semibold">{{ $transfer->vehicle_type }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-bold uppercase tracking-wide text-slate-500">Capacity</dt>
                        <dd class="mt-1 font-semibold">{{ $transfer->max_passengers }} passengers</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-bold uppercase tracking-wide text-slate-500">Luggage</dt>
                        <dd class="mt-1 font-semibold">Up to {{ $transfer->max_luggage }} bags</dd>
                    </div>
                </dl>
                @if ($product['description'])
                    <div class="mt-7 whitespace-pre-line leading-7 text-slate-700">{{ $product['description'] }}</div>
                @endif
            </div>
        </div>

        <aside class="h-fit rounded-3xl border border-stone-200 bg-white p-6 shadow-lg sm:p-8 lg:sticky lg:top-8">
            <p class="text-sm font-bold uppercase tracking-[0.18em] text-emerald-800">Transfer booking</p>
            <h2 class="mt-2 text-2xl font-black">Plan your ride</h2>
            <p class="mt-2 text-sm leading-6 text-slate-600">Tell us when you need the transfer and how many passengers are travelling. The booking will be confirmed by our team.</p>

            <form action="{{ route('transfer-bookings.store') }}" method="POST" class="mt-6 space-y-4">
                @csrf
                <input type="hidden" name="airport_transfer_id" value="{{ $transfer->id }}">
                <div>
                    <label for="customer_name" class="mb-1.5 block text-sm font-semibold">Full name</label>
                    <input id="customer_name" name="customer_name" value="{{ old('customer_name') }}" required maxlength="255" autocomplete="name" class="w-full rounded-xl border border-stone-300 px-4 py-3 outline-none transition focus:border-emerald-700 focus:ring-2 focus:ring-emerald-100">
                    @error('customer_name')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="customer_email" class="mb-1.5 block text-sm font-semibold">Email (optional)</label>
                        <input id="customer_email" name="customer_email" type="email" value="{{ old('customer_email') }}" maxlength="255" autocomplete="email" class="w-full rounded-xl border border-stone-300 px-4 py-3 outline-none transition focus:border-emerald-700 focus:ring-2 focus:ring-emerald-100">
                        @error('customer_email')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="customer_phone" class="mb-1.5 block text-sm font-semibold">Phone number</label>
                        <input id="customer_phone" name="customer_phone" type="tel" value="{{ old('customer_phone') }}" required maxlength="40" autocomplete="tel" class="w-full rounded-xl border border-stone-300 px-4 py-3 outline-none transition focus:border-emerald-700 focus:ring-2 focus:ring-emerald-100">
                        @error('customer_phone')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
                    </div>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="service_date" class="mb-1.5 block text-sm font-semibold">Transfer date</label>
                        <input id="service_date" name="service_date" type="date" min="{{ now()->toDateString() }}" value="{{ old('service_date') }}" required class="w-full rounded-xl border border-stone-300 px-4 py-3 outline-none transition focus:border-emerald-700 focus:ring-2 focus:ring-emerald-100">
                        @error('service_date')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="service_time" class="mb-1.5 block text-sm font-semibold">Service time</label>
                        <input id="service_time" name="service_time" type="time" value="{{ old('service_time') }}" required class="w-full rounded-xl border border-stone-300 px-4 py-3 outline-none transition focus:border-emerald-700 focus:ring-2 focus:ring-emerald-100">
                        @error('service_time')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
                    </div>
                </div>
                <div>
                    <p class="mb-2 text-sm font-semibold">Journey type</p>
                    <label class="flex cursor-pointer gap-3 rounded-xl border border-stone-300 p-4 transition has-[:checked]:border-emerald-700 has-[:checked]:bg-emerald-50">
                        <input type="radio" name="journey_type" value="one_way" @checked(old('journey_type', 'one_way') === 'one_way') required class="mt-1 accent-emerald-800">
                        <span><strong class="block text-sm">One way</strong><span class="mt-1 block text-xs text-slate-500">IDR {{ number_format($product['one_way_price'], 0, '.', ',') }} per vehicle</span></span>
                    </label>
                    <label class="mt-2 flex cursor-pointer gap-3 rounded-xl border border-stone-300 p-4 transition has-[:checked]:border-emerald-700 has-[:checked]:bg-emerald-50">
                        <input type="radio" name="journey_type" value="return" @checked(old('journey_type') === 'return') required class="mt-1 accent-emerald-800">
                        <span><strong class="block text-sm">Return</strong><span class="mt-1 block text-xs text-slate-500">IDR {{ number_format($product['return_price'], 0, '.', ',') }} per vehicle</span></span>
                    </label>
                    @error('journey_type')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
                </div>
                <div>
                    <p class="mb-2 text-sm font-semibold">Return leg details (required for return)</p>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="return_date" class="mb-1.5 block text-sm font-semibold">Return date</label>
                            <input id="return_date" name="return_date" type="date" min="{{ old('service_date', now()->toDateString()) }}" value="{{ old('return_date') }}" class="w-full rounded-xl border border-stone-300 px-4 py-3 outline-none transition focus:border-emerald-700 focus:ring-2 focus:ring-emerald-100">
                            @error('return_date')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="return_time" class="mb-1.5 block text-sm font-semibold">Return time</label>
                            <input id="return_time" name="return_time" type="time" value="{{ old('return_time') }}" class="w-full rounded-xl border border-stone-300 px-4 py-3 outline-none transition focus:border-emerald-700 focus:ring-2 focus:ring-emerald-100">
                            @error('return_time')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
                        </div>
                    </div>
                </div>
                <div>
                    <label for="passengers" class="mb-1.5 block text-sm font-semibold">Number of passengers</label>
                    <input id="passengers" name="passengers" type="number" min="1" max="{{ $transfer->max_passengers }}" value="{{ old('passengers', 1) }}" required class="w-full rounded-xl border border-stone-300 px-4 py-3 outline-none transition focus:border-emerald-700 focus:ring-2 focus:ring-emerald-100">
                    <p class="mt-1 text-xs text-slate-500">Up to {{ $transfer->max_passengers }} passengers for this vehicle.</p>
                    @error('passengers')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
                </div>
                @if ($transfer->transfer_type !== \App\Models\AirportTransfer::TYPE_HOTEL_TO_HOTEL)
                    <div>
                        <label for="flight_number" class="mb-1.5 block text-sm font-semibold">Flight number (optional)</label>
                        <input id="flight_number" name="flight_number" value="{{ old('flight_number') }}" maxlength="40" class="w-full rounded-xl border border-stone-300 px-4 py-3 outline-none transition focus:border-emerald-700 focus:ring-2 focus:ring-emerald-100">
                        @error('flight_number')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
                    </div>
                @endif
                <div>
                    <label for="customer_note" class="mb-1.5 block text-sm font-semibold">Notes (optional)</label>
                    <textarea id="customer_note" name="customer_note" rows="3" maxlength="2000" class="w-full rounded-xl border border-stone-300 px-4 py-3 outline-none transition focus:border-emerald-700 focus:ring-2 focus:ring-emerald-100">{{ old('customer_note') }}</textarea>
                    @error('customer_note')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
                </div>
                <button type="submit" class="w-full rounded-xl bg-emerald-900 px-5 py-4 font-bold text-white transition hover:bg-emerald-800">Request transfer booking</button>
                <p class="text-center text-xs text-slate-500">This is a transfer request, not an order or payment.</p>
            </form>
        </aside>
    </section>
@endsection
