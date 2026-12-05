<div>
    <!-- It always seems impossible until it is done. - Nelson Mandela -->
</div>
@extends('layouts.storefront')

@section('title', 'Activities, Day Trips & Transfers in Bali | '.config('app.name'))

@section('content')
    <section class="relative overflow-hidden bg-emerald-950 text-white">
        <div class="absolute inset-0" data-hero-slideshow aria-hidden="true">
            @foreach ($slideImages as $image)
                <img
                    src="{{ $image }}"
                    alt=""
                    data-hero-slide
                    class="absolute inset-0 h-full w-full object-cover transition-opacity duration-1000 motion-reduce:transition-none {{ $loop->first ? 'opacity-100' : 'opacity-0' }}"
                >
            @endforeach
        </div>
        <div class="absolute inset-0 bg-gradient-to-r from-emerald-950/90 via-emerald-950/75 to-emerald-950/60"></div>
        <div class="relative mx-auto grid max-w-7xl gap-10 px-5 py-20 lg:grid-cols-[1.2fr_0.8fr] lg:items-center lg:px-8 lg:py-28">
            <div>
                <p class="mb-5 text-sm font-bold uppercase tracking-[0.25em] text-emerald-300">Explore Bali your way</p>
                <h1 class="max-w-3xl text-4xl font-black leading-tight tracking-tight sm:text-6xl">Bali experiences, made easy to plan.</h1>
                <p class="mt-6 max-w-2xl text-lg leading-8 text-emerald-100">Choose an activity or day trip, or book an airport pickup, drop-off, or hotel transfer through its own booking form.</p>
                <div class="mt-8 flex flex-wrap gap-3">
                    <button
                        type="button"
                        data-open-catalog-search
                        class="inline-flex items-center gap-2 rounded-full bg-amber-300 px-6 py-3 font-bold text-emerald-950 transition hover:bg-amber-200"
                    >
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                            <circle cx="11" cy="11" r="7" />
                            <path d="m16 16 4 4" />
                        </svg>
                        Search experiences
                    </button>
                    <a href="{{ route('catalog.all') }}" class="inline-flex rounded-full border border-white/30 px-6 py-3 font-bold text-white transition hover:bg-white/10">Browse all packages</a>
                </div>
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
        @if ($slideImages->count() > 1)
            <button type="button" data-hero-slideshow-toggle class="absolute bottom-4 right-5 hidden rounded-full border border-white/40 bg-emerald-950/70 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-950 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white lg:right-8">
                Pause slideshow
            </button>
        @endif
    </section>

    @if ($recommendedDestinations->isNotEmpty())
        <section id="destinasi" class="bg-white">
            <div class="mx-auto max-w-7xl px-5 py-16 lg:px-8 lg:py-20">
                <div class="mb-9 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <p class="text-sm font-bold uppercase tracking-[0.2em] text-emerald-800">Where to go</p>
                        <h2 class="mt-2 text-3xl font-black tracking-tight sm:text-4xl">Recommended destinations</h2>
                    </div>
                    <a href="{{ route('destinations.index') }}" class="font-bold text-emerald-800 transition hover:text-emerald-950">Explore all Destinations <span aria-hidden="true">&rarr;</span></a>
                </div>

                <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-4">
                    @foreach ($recommendedDestinations as $destination)
                        <a href="{{ route('destinations.show', ['destination' => $destination['slug']]) }}" class="group overflow-hidden rounded-3xl border border-stone-200 bg-stone-50 shadow-sm transition hover:-translate-y-1 hover:shadow-xl">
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
            <a href="{{ route('catalog.all') }}" class="inline-flex items-center gap-2 font-bold text-emerald-800 transition hover:text-emerald-950">
                Explore all experiences
                <span aria-hidden="true">&rarr;</span>
            </a>
        </div>

        <x-catalog-product-grid
            :products="$products"
            :usd-idr-rate="$usdIdrRate"
            empty-title="Packages are being prepared"
            empty-message="Please check back soon for activities, day trips, and transfers."
        />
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

    <dialog data-catalog-search-dialog class="m-auto w-[calc(100%_-_2rem)] max-w-2xl rounded-3xl bg-white p-0 text-slate-900 shadow-2xl backdrop:bg-slate-950/70">
        <div class="p-6 sm:p-8">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <p class="text-sm font-bold uppercase tracking-[0.2em] text-emerald-800">Find your experience</p>
                    <h2 class="mt-2 text-2xl font-black sm:text-3xl">Where and when will you explore?</h2>
                </div>
                <button type="button" data-close-catalog-search aria-label="Close search" class="grid size-10 shrink-0 place-items-center rounded-full bg-stone-100 text-slate-600 transition hover:bg-stone-200 hover:text-slate-900">
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                        <path d="m6 6 12 12M18 6 6 18" />
                    </svg>
                </button>
            </div>

            <form action="{{ route('catalog.all') }}" method="GET" class="mt-7 grid gap-4 sm:grid-cols-[1fr_0.75fr_auto] sm:items-end">
                <div>
                    <label for="catalog-search-query" class="mb-1.5 block text-sm font-bold">Place or activity</label>
                    <input
                        id="catalog-search-query"
                        name="q"
                        type="search"
                        list="catalog-search-suggestions"
                        maxlength="100"
                        autocomplete="off"
                        placeholder="Try Ubud, Nusa Penida, or rafting"
                        class="w-full rounded-xl border border-stone-300 bg-white px-4 py-3 outline-none transition focus:border-emerald-700 focus:ring-2 focus:ring-emerald-100"
                    >
                    <datalist id="catalog-search-suggestions">
                        @foreach ($searchSuggestions as $suggestion)
                            <option value="{{ $suggestion }}"></option>
                        @endforeach
                    </datalist>
                    <p class="mt-1.5 text-xs text-slate-500">Popular recommendations are suggested as you type.</p>
                </div>
                <div>
                    <label for="catalog-search-date" class="mb-1.5 block text-sm font-bold">Travel date</label>
                    <input
                        id="catalog-search-date"
                        name="date"
                        type="date"
                        min="{{ now()->toDateString() }}"
                        class="w-full rounded-xl border border-stone-300 bg-white px-4 py-3 outline-none transition focus:border-emerald-700 focus:ring-2 focus:ring-emerald-100"
                    >
                </div>
                <button type="submit" aria-label="Search catalog" class="inline-flex h-12 items-center justify-center gap-2 rounded-xl bg-emerald-900 px-5 font-bold text-white transition hover:bg-emerald-800 sm:w-12 sm:px-0">
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                        <circle cx="11" cy="11" r="7" />
                        <path d="m16 16 4 4" />
                    </svg>
                    <span class="sm:sr-only">Search</span>
                </button>
            </form>
        </div>
    </dialog>
@endsection
