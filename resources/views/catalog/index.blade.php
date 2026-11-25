<div>
    <!-- It always seems impossible until it is done. - Nelson Mandela -->
</div>
@extends('layouts.storefront')

@section('title', 'Activities, Day Trips & Transfers in Bali | '.config('app.name'))

@section('content')
    <section class="relative overflow-hidden bg-emerald-950 text-white">
        <div class="absolute inset-0 bg-[radial-gradient(ellipse_at_top_right,_var(--tw-gradient-stops))] from-emerald-700/70 via-emerald-950 to-emerald-950"></div>
        <div class="relative mx-auto grid max-w-7xl gap-10 px-5 py-20 lg:grid-cols-[1.2fr_0.8fr] lg:items-center lg:px-8 lg:py-28">
            <div>
                <p class="mb-5 text-sm font-bold uppercase tracking-[0.25em] text-emerald-300">Explore Bali your way</p>
                <h1 class="max-w-3xl text-4xl font-black leading-tight tracking-tight sm:text-6xl">Bali experiences, made easy to plan.</h1>
                <p class="mt-6 max-w-2xl text-lg leading-8 text-emerald-100">Choose an activity or day trip, or book an airport pickup, drop-off, or hotel transfer through its own booking form.</p>
                <a href="#produk" class="mt-8 inline-flex rounded-full bg-amber-300 px-6 py-3 font-bold text-emerald-950 transition hover:bg-amber-200">Browse all packages</a>
            </div>
            <div class="grid grid-cols-2 gap-3 text-center">
                <div class="rounded-3xl border border-white/15 bg-white/10 p-6 backdrop-blur">
                    <span class="block text-3xl font-black">01</span>
                    <span class="mt-2 block text-sm text-emerald-100">Choose one product</span>
                </div>
                <div class="rounded-3xl border border-white/15 bg-white/10 p-6 backdrop-blur">
                    <span class="block text-3xl font-black">30%</span>
                    <span class="mt-2 block text-sm text-emerald-100">Deposit option</span>
                </div>
                <div class="col-span-2 rounded-3xl border border-white/15 bg-white/10 p-6 text-left backdrop-blur">
                    <span class="block font-bold">Confirmation from our team</span>
                    <span class="mt-1 block text-sm text-emerald-100">We will coordinate your trip and payment after receiving your booking.</span>
                </div>
            </div>
        </div>
    </section>

    <section id="produk" class="mx-auto max-w-7xl px-5 py-16 lg:px-8 lg:py-20">
        <div class="mb-9 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-sm font-bold uppercase tracking-[0.2em] text-emerald-800">Travel catalog</p>
                <h2 class="mt-2 text-3xl font-black tracking-tight sm:text-4xl">Find your next experience</h2>
            </div>
            <p class="max-w-xl text-slate-600">Activities and day trips have clear prices; transfer fares depend on your route and are booked separately.</p>
        </div>

        @if ($products->isEmpty())
            <div class="rounded-3xl border border-dashed border-stone-300 bg-white px-6 py-16 text-center">
                <p class="text-lg font-bold text-slate-800">Packages are being prepared</p>
                <p class="mt-2 text-slate-500">Please check back soon for activities, day trips, and transfers.</p>
            </div>
        @else
            <div class="grid gap-6 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($products as $product)
                    <article class="group overflow-hidden rounded-3xl border border-stone-200 bg-white shadow-sm transition hover:-translate-y-1 hover:shadow-xl">
                        <a href="{{ $product['type'] === 'transfer' ? route('transfers.index') : route('products.show', ['type' => $product['type'], 'slug' => $product['slug']]) }}" class="block">
                            @if ($product['image'])
                                <img src="{{ $product['image'] }}" alt="{{ $product['title'] }}" class="h-56 w-full object-cover transition duration-500 group-hover:scale-[1.02]" loading="lazy">
                            @else
                                <div class="flex h-56 items-end bg-gradient-to-br from-emerald-800 via-teal-700 to-amber-500 p-6">
                                    <span class="text-4xl font-black text-white/90">{{ $product['type_label'] }}</span>
                                </div>
                            @endif
                            <div class="p-6">
                                <div class="flex items-center justify-between gap-3">
                                    <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-bold uppercase tracking-wide text-emerald-800">{{ $product['type_label'] }}</span>
                                    @if ($product['has_discount'])
                                        <span class="text-xs font-bold text-rose-700">Special offer</span>
                                    @endif
                                </div>
                                <h3 class="mt-4 text-xl font-black leading-snug text-slate-900">{{ $product['title'] }}</h3>
                                @if ($product['subtitle'])
                                    <p class="mt-2 text-sm text-slate-500">{{ $product['subtitle'] }}</p>
                                @endif
                                @if ($product['description'])
                                    <p class="mt-4 line-clamp-2 text-sm leading-6 text-slate-600">{{ $product['description'] }}</p>
                                @endif
                                <div class="mt-6 flex items-end justify-between border-t border-stone-100 pt-5">
                                    <div>
                                        @if ($product['type'] === 'transfer')
                                            <p class="text-lg font-black text-emerald-900">Route-based pricing</p>
                                            <span class="text-xs font-medium text-slate-500">Choose your route to see fares</span>
                                        @else
                                            @if ($product['has_discount'])
                                                <p class="text-sm text-slate-400 line-through">IDR {{ number_format($product['regular_price'], 0, '.', ',') }}</p>
                                            @endif
                                            <p class="text-lg font-black text-emerald-900">IDR {{ number_format($product['price'], 0, '.', ',') }} <span class="text-xs font-medium text-slate-500">{{ $product['unit_label'] }}</span></p>
                                        @endif
                                    </div>
                                    <span class="font-bold text-emerald-800 transition group-hover:translate-x-1">View details &rarr;</span>
                                </div>
                            </div>
                        </a>
                    </article>
                @endforeach
            </div>
        @endif
    </section>

    <section id="cara-pesan" class="bg-amber-50">
        <div class="mx-auto grid max-w-7xl gap-8 px-5 py-16 md:grid-cols-3 lg:px-8">
            <div>
                <p class="text-sm font-bold uppercase tracking-[0.2em] text-amber-800">How to book</p>
                <h2 class="mt-2 text-3xl font-black">Simple from start to finish.</h2>
            </div>
            <div class="rounded-2xl bg-white p-6">
                <span class="text-sm font-black text-amber-700">01 / CHOOSE</span>
                <h3 class="mt-2 text-lg font-bold">Choose a product</h3>
                <p class="mt-2 text-sm leading-6 text-slate-600">Choose an activity or day trip, or open Transfers for a dedicated airport or hotel transfer booking.</p>
            </div>
            <div class="rounded-2xl bg-white p-6">
                <span class="text-sm font-black text-amber-700">02 / BOOK</span>
                <h3 class="mt-2 text-lg font-bold">Enter your trip details</h3>
                <p class="mt-2 text-sm leading-6 text-slate-600">Select a date, the number of participants or passengers, and your contact information.</p>
            </div>
            <div class="rounded-2xl bg-white p-6">
                <span class="text-sm font-black text-amber-700">03 / CONFIRM</span>
                <h3 class="mt-2 text-lg font-bold">Arrange payment</h3>
                <p class="mt-2 text-sm leading-6 text-slate-600">Choose a deposit or pay later for activities and day trips. Transfer requests are confirmed separately by our team.</p>
            </div>
        </div>
    </section>
@endsection
