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
                <div class="mt-8 grid max-w-3xl gap-3 sm:grid-cols-3">
                    <div class="flex items-center gap-3 rounded-2xl border border-white/15 bg-white/10 p-4 backdrop-blur">
                        <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-emerald-300/15 text-emerald-200">
                            <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M8 3v3m8-3v3M5 9h14M6 5h12a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2Z" />
                                <path d="m9 15 2 2 4-4" />
                            </svg>
                        </span>
                        <span class="text-sm font-bold leading-snug">Free Cancellation</span>
                    </div>
                    <div class="flex items-center gap-3 rounded-2xl border border-white/15 bg-white/10 p-4 backdrop-blur">
                        <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-amber-300/15 text-amber-200">
                            <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M3 13v-2l2-5h12l3 5v7h-2m-12 0H4a1 1 0 0 1-1-1v-4h17" />
                                <path d="M7 18h8m-9-5h1m8 0h1" />
                                <circle cx="7" cy="18" r="2" />
                                <circle cx="17" cy="18" r="2" />
                            </svg>
                        </span>
                        <span class="text-sm font-bold leading-snug">Pickup Available</span>
                    </div>
                    <div class="flex items-center gap-3 rounded-2xl border border-white/15 bg-white/10 p-4 backdrop-blur">
                        <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-sky-300/15 text-sky-200">
                            <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="m3 6 6-3 6 3 6-3v15l-6 3-6-3-6 3V6Z" />
                                <path d="M9 3v15m6-12v15" />
                                <path d="M12 8a3 3 0 0 1 3 3c0 2-3 5-3 5s-3-3-3-5a3 3 0 0 1 3-3Z" />
                                <circle cx="12" cy="11" r="1" />
                            </svg>
                        </span>
                        <span>
                            <span class="block text-sm font-bold leading-snug">Guided Tour</span>
                            <span class="mt-0.5 block text-xs leading-snug text-emerald-100">Led by expert local guide</span>
                        </span>
                    </div>
                </div>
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

    @if ($recommendedDestinations->isNotEmpty())
        <section id="destinasi" class="bg-white">
            <div class="mx-auto max-w-7xl px-5 py-16 lg:px-8 lg:py-20">
                <div class="mb-9 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <p class="text-sm font-bold uppercase tracking-[0.2em] text-emerald-800">Where to go</p>
                        <h2 class="mt-2 text-3xl font-black tracking-tight sm:text-4xl">Recommended destinations</h2>
                    </div>
                    <a href="#produk" class="font-bold text-emerald-800 transition hover:text-emerald-950">Explore all experiences <span aria-hidden="true">&rarr;</span></a>
                </div>

                <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-4">
                    @foreach ($recommendedDestinations as $destination)
                        <a href="#produk" class="group overflow-hidden rounded-3xl border border-stone-200 bg-stone-50 shadow-sm transition hover:-translate-y-1 hover:shadow-xl">
                            <div class="relative h-56 overflow-hidden">
                                @if ($destination['image'])
                                    <img src="{{ $destination['image'] }}" alt="{{ $destination['name'] }}" class="h-full w-full object-cover transition duration-500 group-hover:scale-105" loading="lazy">
                                @else
                                    <div class="grid h-full place-items-center bg-gradient-to-br from-emerald-800 via-teal-700 to-amber-500 text-white">
                                        <svg class="size-16 opacity-90 transition duration-300 group-hover:-translate-y-1" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11Z" />
                                            <path d="m9 12 2 2 4-4" />
                                        </svg>
                                    </div>
                                @endif
                                <div class="absolute inset-0 bg-gradient-to-t from-slate-950/75 via-transparent to-transparent"></div>
                                @if ($destination['region'])
                                    <span class="absolute bottom-4 left-4 inline-flex items-center gap-1.5 rounded-full border border-white/25 bg-white/15 px-3 py-1.5 text-xs font-bold text-white backdrop-blur">
                                        <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z" />
                                            <circle cx="12" cy="10" r="2.5" />
                                        </svg>
                                        {{ $destination['region'] }}
                                    </span>
                                @endif
                            </div>
                            <div class="p-5">
                                <h3 class="text-xl font-black text-slate-900 transition group-hover:text-emerald-800">{{ $destination['name'] }}</h3>
                                @if ($destination['description'])
                                    <p class="mt-2 line-clamp-2 text-sm leading-6 text-slate-600">{{ $destination['description'] }}</p>
                                @endif
                                <span class="mt-4 inline-flex items-center gap-2 text-sm font-bold text-emerald-800">
                                    Discover experiences
                                    <span class="transition group-hover:translate-x-1" aria-hidden="true">&rarr;</span>
                                </span>
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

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
                                <x-rating class="mt-2" />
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
                                                <x-price :amount="$product['regular_price']" :rate="$usdIdrRate" class="text-sm text-slate-400 line-through" />
                                            @endif
                                            <p class="text-lg font-black text-emerald-900"><x-price :amount="$product['price']" :rate="$usdIdrRate" /> <span class="text-xs font-medium text-slate-500">{{ $product['unit_label'] }}</span></p>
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
