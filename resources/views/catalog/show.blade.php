<div>
    <!-- Simplicity is the consequence of refined emotions. - Jean D'Alembert -->
</div>
@extends('layouts.storefront')

@section('title', $product['title'].' | '.config('app.name'))
@section('meta_description', $product['description'] ?: 'Book '.$product['title'].' in Bali.')

@section('content')
    <div class="mx-auto max-w-7xl px-5 py-8 lg:px-8">
        <a href="{{ route('catalog.all') }}" class="text-sm font-bold text-emerald-800 hover:text-emerald-950">&larr; Back to catalog</a>
    </div>

    <section class="mx-auto grid w-full max-w-7xl gap-10 px-5 pb-12 lg:grid-cols-[minmax(0,1fr)_minmax(0,0.8fr)] lg:px-8">
        <div class="min-w-0 w-full">
            @if ($product['image'])
                <img src="{{ $product['image'] }}" alt="{{ $product['title'] }}" class="h-80 w-full rounded-3xl object-cover sm:h-[28rem]">
            @else
                <div class="flex h-80 items-end rounded-3xl bg-gradient-to-br from-emerald-800 via-teal-700 to-amber-500 p-8 sm:h-[28rem]">
                    <span class="text-4xl font-black text-white">{{ $product['type_label'] }}</span>
                </div>
            @endif
            @if ($product['gallery'])
                <div data-itinerary-gallery class="mt-4">
                    <h2 class="sr-only">Gallery</h2>
                    <div class="flex items-center gap-2">
                        @if (count($product['gallery']) > 1)
                            <button type="button" data-itinerary-previous aria-label="Previous gallery photos" class="hidden size-10 shrink-0 items-center justify-center rounded-full border border-stone-300 bg-white font-bold text-emerald-900 shadow-sm transition hover:bg-stone-100 sm:flex">&larr;</button>
                        @endif
                        <div data-itinerary-gallery-track class="flex min-w-0 flex-1 snap-x snap-mandatory gap-3 overflow-x-auto scroll-smooth pb-1 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
                            @foreach ($product['gallery'] as $image)
                                <a href="{{ $image }}" data-itinerary-photo aria-label="View gallery photo {{ $loop->iteration }} of {{ $product['title'] }}" class="w-[42%] shrink-0 snap-start overflow-hidden rounded-2xl bg-stone-100 sm:w-[24%]">
                                    <img src="{{ $image }}" alt="{{ $product['title'] }} - gallery photo {{ $loop->iteration }}" loading="lazy" class="aspect-[4/3] w-full object-cover transition duration-300 hover:scale-105">
                                </a>
                            @endforeach
                        </div>
                        @if (count($product['gallery']) > 1)
                            <button type="button" data-itinerary-next aria-label="Next gallery photos" class="hidden size-10 shrink-0 items-center justify-center rounded-full border border-stone-300 bg-white font-bold text-emerald-900 shadow-sm transition hover:bg-stone-100 sm:flex">&rarr;</button>
                        @endif
                    </div>
                </div>
            @endif
            <div id="overview" class="mt-8 scroll-mt-28">
                <span class="rounded-full bg-emerald-100 px-3 py-1 text-xs font-bold uppercase tracking-wide text-emerald-900">{{ $product['type_label'] }}</span>
                <h1 class="mt-4 text-3xl font-black leading-tight tracking-tight sm:text-5xl">{{ $product['title'] }}</h1>
                <x-rating :rating="$product['rating']" :count="$product['review_count']" class="mt-4" />
                @if ($product['subtitle'])
                    <p class="mt-3 text-lg text-slate-500">{{ $product['subtitle'] }}</p>
                @endif
                <div class="mt-6 flex items-baseline gap-3">
                    <x-price :amount="$product['price']" :rate="$usdIdrRate" class="text-2xl font-black text-emerald-900" />
                    <span class="text-sm text-slate-500">{{ $product['unit_label'] }}</span>
                </div>
                @if ($product['pricing_tiers'])
                    <div class="mt-4 flex flex-wrap gap-2">
                        @foreach ($product['pricing_tiers'] as $tier)
                            <span class="rounded-full bg-emerald-50 px-3 py-1.5 text-xs font-bold text-emerald-800">
                                {{ $tier['min_people'] }}-{{ $tier['max_people'] }} people: {{ rtrim(rtrim(number_format($tier['discount_percentage'], 2, '.', ''), '0'), '.') }}% off
                            </span>
                        @endforeach
                    </div>
                @endif
                <nav
                    data-table-of-contents
                    data-toc-mobile-header-offset
                    aria-label="Table of contents"
                    class="sticky top-[var(--toc-top-offset,65px)] z-40 mt-5 w-full min-w-0 overflow-hidden border-y border-stone-200 bg-white/95 py-1.5 backdrop-blur transition-[top] duration-300 ease-in-out motion-reduce:transition-none md:top-0"
                >
                    <div
                        data-toc-track
                        class="flex w-full max-w-full touch-pan-x snap-x snap-mandatory items-center gap-1 overflow-x-auto overscroll-x-contain overflow-y-hidden [scrollbar-width:none] [&::-webkit-scrollbar]:hidden"
                    >
                        <a data-toc-link href="#overview" class="toc-link shrink-0 rounded-full px-2.5 py-1 text-xs font-bold text-slate-600 transition">Overview</a>
                        @if ($product['description'])
                            <a data-toc-link href="#description" class="toc-link shrink-0 rounded-full px-2.5 py-1 text-xs font-bold text-slate-600 transition">Description</a>
                        @endif
                        @if ($product['inclusions'] || $product['exclusions'])
                            <a data-toc-link href="#included-excluded" class="toc-link shrink-0 rounded-full px-2.5 py-1 text-xs font-bold text-slate-600 transition">Included / Excluded</a>
                        @endif
                        @if ($product['itinerary'])
                            <a data-toc-link href="#itinerary" class="toc-link shrink-0 rounded-full px-2.5 py-1 text-xs font-bold text-slate-600 transition">Itinerary</a>
                        @endif
                        @if ($product['review_count'] > 0)
                            <a data-toc-link href="#reviews" class="toc-link shrink-0 rounded-full px-2.5 py-1 text-xs font-bold text-slate-600 transition">Reviews</a>
                        @endif
                    </div>
                </nav>
                @if ($product['description'])
                    <div id="description" class="mt-7 scroll-mt-28">
                        <div class="rich-text text-slate-700">{!! $product['description_html'] !!}</div>
                    </div>
                @endif
                <div class="mt-8 grid max-w-3xl gap-3 sm:grid-cols-2">
                    <div class="flex min-h-20 items-center gap-3 rounded-2xl border border-stone-200 bg-white p-4 shadow-sm transition hover:-translate-y-0.5 hover:border-emerald-200 hover:shadow-md">
                        <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-emerald-100 text-emerald-700">
                            <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M8 3v3m8-3v3M5 9h14M6 5h12a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2Z" />
                                <path d="m9 15 2 2 4-4" />
                            </svg>
                        </span>
                        <span class="text-sm font-bold leading-snug text-slate-800">Free Cancellation</span>
                    </div>
                    <div class="flex min-h-20 items-center gap-3 rounded-2xl border border-stone-200 bg-white p-4 shadow-sm transition hover:-translate-y-0.5 hover:border-emerald-200 hover:shadow-md">
                        <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-amber-100 text-amber-700">
                            <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M3 13v-2l2-5h12l3 5v7h-2m-12 0H4a1 1 0 0 1-1-1v-4h17" />
                                <path d="M7 18h8m-9-5h1m8 0h1" />
                                <circle cx="7" cy="18" r="2" />
                                <circle cx="17" cy="18" r="2" />
                            </svg>
                        </span>
                        <span class="text-sm font-bold leading-snug text-slate-800">Pickup Available</span>
                    </div>
                    <div class="flex min-h-20 items-center gap-3 rounded-2xl border border-stone-200 bg-white p-4 shadow-sm transition hover:-translate-y-0.5 hover:border-emerald-200 hover:shadow-md">
                        <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-sky-100 text-sky-700">
                            <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M3 5h11l7 7-7 7H3V5Z" />
                                <circle cx="8" cy="10" r="1.5" />
                                <path d="M12 11h3m-3 3h5" />
                            </svg>
                        </span>
                        <span>
                            <span class="block text-sm font-bold leading-snug text-slate-800">Clear and Low Price</span>
                            <span class="mt-0.5 block text-xs leading-snug text-slate-500">Always clear and low price</span>
                        </span>
                    </div>
                    <div class="flex min-h-20 items-center gap-3 rounded-2xl border border-stone-200 bg-white p-4 shadow-sm transition hover:-translate-y-0.5 hover:border-emerald-200 hover:shadow-md">
                        <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-sky-100 text-sky-700">
                            <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="m3 6 6-3 6 3 6-3v15l-6 3-6-3-6 3V6Z" />
                                <path d="M9 3v15m6-12v15" />
                                <path d="M12 8a3 3 0 0 1 3 3c0 2-3 5-3 5s-3-3-3-5a3 3 0 0 1 3-3Z" />
                                <circle cx="12" cy="11" r="1" />
                            </svg>
                        </span>
                        <span>
                            <span class="block text-sm font-bold leading-snug text-slate-800">Local Guided Tour</span>
                            <span class="mt-0.5 block text-xs leading-snug text-slate-500">Led by expert local guide</span>
                        </span>
                    </div>
                </div>
                @if ($product['inclusions'] || $product['exclusions'])
                    <div id="included-excluded" class="mt-8 grid scroll-mt-28 gap-6 sm:grid-cols-2">
                        @if ($product['inclusions'])
                            <div>
                                <h2 class="text-lg font-bold">Included</h2>
                                <ul class="mt-3 grid gap-2">
                                    @foreach ($product['inclusions'] as $inclusion)
                                        <li class="rounded-xl bg-white px-4 py-3 text-sm text-slate-700 shadow-sm"><span aria-hidden="true" class="mr-2 font-bold text-emerald-700">+</span>{{ $inclusion }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        @if ($product['exclusions'])
                            <div>
                                <h2 class="text-lg font-bold">Not Included</h2>
                                <ul class="mt-3 grid gap-2">
                                    @foreach ($product['exclusions'] as $exclusion)
                                        <li class="rounded-xl bg-white px-4 py-3 text-sm text-slate-700 shadow-sm"><span aria-hidden="true" class="mr-2 font-bold text-slate-400">-</span>{{ $exclusion }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                    </div>
                @endif

                @if ($product['gallery'] || $product['itinerary'])
                    <div id="itinerary" class="mt-8 scroll-mt-28">
                        <h2 class="text-lg font-bold">Itinerary</h2>
                        <ol class="mt-3 space-y-3">
                            @foreach ($product['itinerary'] as $item)
                                <li class="flex gap-4 rounded-2xl bg-white p-4 shadow-sm">
                                    <span class="min-w-20 text-sm font-bold text-emerald-800">{{ $item['time'] ?: 'Schedule' }}</span>
                                    <div class="min-w-0 flex-1 text-sm leading-6 text-slate-700">
                                        <strong>{{ $item['title'] }}</strong>
                                        @if ($item['notes'])<p class="whitespace-pre-line">{{ $item['notes'] }}</p>@endif
                                        @if ($item['images'])
                                            <div data-itinerary-gallery class="mt-3 w-36 max-w-full">
                                                <div data-itinerary-gallery-track class="flex snap-x snap-mandatory overflow-x-auto rounded-xl">
                                                    @foreach ($item['images'] as $image)
                                                        <a href="{{ $image }}" data-itinerary-photo aria-label="View photo {{ $loop->iteration }} of {{ $item['title'] }}" class="w-full shrink-0 snap-start">
                                                            <img src="{{ $image }}" alt="{{ $item['title'] }} - photo {{ $loop->iteration }}" loading="lazy" class="h-24 w-full object-cover">
                                                        </a>
                                                    @endforeach
                                                </div>
                                                @if (count($item['images']) > 1)
                                                    <div class="mt-2 flex items-center justify-between gap-2">
                                                        <button type="button" data-itinerary-previous hidden aria-label="Previous photo of {{ $item['title'] }}" class="rounded-lg border border-stone-300 px-3 py-1 font-bold hover:bg-stone-100">&larr;</button>
                                                        <span class="text-xs text-slate-500">Swipe photos</span>
                                                        <button type="button" data-itinerary-next hidden aria-label="Next photo of {{ $item['title'] }}" class="rounded-lg border border-stone-300 px-3 py-1 font-bold hover:bg-stone-100">&rarr;</button>
                                                    </div>
                                                @endif
                                            </div>
                                        @endif
                                    </div>
                                </li>
                            @endforeach
                        </ol>
                    </div>
                @endif
            </div>
        </div>

        @php
            $previewParticipants = filter_var(old('participants', $selectedParticipants), FILTER_VALIDATE_INT, [
                'options' => ['min_range' => 1, 'max_range' => $product['max_participants']],
            ]);
            $converter = app(\App\Services\CurrencyConverter::class);
            $previewPercentage = 0;
            if ($previewParticipants !== false) {
                foreach ($product['pricing_tiers'] as $tier) {
                    if ($previewParticipants >= $tier['min_people'] && $previewParticipants <= $tier['max_people']) {
                        $previewPercentage = (float) $tier['discount_percentage'];
                        break;
                    }
                }
            }
            $previewUnitPriceInCents = intdiv(
                ($converter->toMinorUnits($product['regular_price']) * (10000 - (int) round($previewPercentage * 100))) + 5000,
                10000,
            );
            $previewUnitPrice = $previewParticipants === false
                ? $product['regular_price']
                : $converter->fromMinorUnits($previewUnitPriceInCents);
            $previewTotal = $previewParticipants === false
                ? $product['regular_price']
                : $converter->fromMinorUnits($converter->toMinorUnits($previewUnitPrice) * $previewParticipants);
            $previewRegularTotal = $previewParticipants === false
                ? $product['regular_price']
                : $converter->fromMinorUnits($converter->toMinorUnits($product['regular_price']) * $previewParticipants);
            $previewBookingOption = old('booking_option', $selectedBookingOption);
            $isCharter = $product['car_charter_enabled'] && $previewBookingOption === 'car_charter';
        @endphp
        <aside id="booking" class="h-fit min-w-0 scroll-mt-24 rounded-3xl border border-stone-200 bg-white p-6 shadow-lg sm:p-8 lg:sticky lg:top-8">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <p class="text-sm font-bold uppercase tracking-[0.18em] text-emerald-800">Check availability</p>
                    <h2 class="mt-2 text-2xl font-black">Plan your trip</h2>
                </div>
            </div>
            <p class="mt-2 text-sm leading-6 text-slate-600">Choose your date and number of travelers to see the total price.</p>

            @if ($product['pricing_tiers'])
                <div class="-mx-1 mt-4 flex gap-1.5 overflow-x-auto px-1 pb-1" data-discount-tiers aria-label="Tiered discount options">
                    @foreach ($product['pricing_tiers'] as $tier)
                        @php
                            $tierPercentage = rtrim(rtrim(number_format($tier['discount_percentage'], 2, '.', ''), '0'), '.');
                            $tierIsActive = $previewParticipants !== false
                                && $previewParticipants >= $tier['min_people']
                                && $previewParticipants <= $tier['max_people'];
                        @endphp
                        <div
                            data-discount-tier
                            data-min-people="{{ $tier['min_people'] }}"
                            data-max-people="{{ $tier['max_people'] }}"
                            data-percentage="{{ $tier['discount_percentage'] }}"
                            class="{{ $tierIsActive ? 'border-emerald-600 bg-emerald-50 ring-1 ring-emerald-100' : 'border-stone-200 bg-white' }} flex shrink-0 items-center gap-1.5 rounded-full border px-2.5 py-1.5 whitespace-nowrap transition"
                        >
                            <span class="text-[11px] font-bold text-slate-700">{{ $tier['min_people'] }}-{{ $tier['max_people'] }} people</span>
                            <span data-tier-badge class="rounded-full {{ $tierIsActive ? 'bg-emerald-700 text-white' : 'bg-amber-100 text-amber-900' }} px-2 py-0.5 text-[11px] font-black">
                                {{ $tierPercentage }}%
                            </span>
                        </div>
                    @endforeach
                </div>
            @endif

            <form action="{{ route('orders.create', ['type' => $product['type'], 'slug' => $product['slug']]) }}" method="GET" class="mt-6 space-y-4">
                <div>
                    <label for="service_date" class="mb-1.5 block text-sm font-semibold">Service date</label>
                    <input id="service_date" name="service_date" type="date" min="{{ now()->toDateString() }}" value="{{ old('service_date', $selectedDate) }}" required class="w-full rounded-xl border border-stone-300 bg-white px-4 py-3 shadow-sm outline-none transition focus:border-emerald-700 focus:ring-2 focus:ring-emerald-100">
                    @error('service_date')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="participants" class="mb-1.5 block text-sm font-semibold">Number of travelers</label>
                    <input id="participants" name="participants" type="number" min="1" max="{{ $product['max_participants'] }}" value="{{ old('participants', $selectedParticipants) }}" required class="w-full rounded-xl border border-stone-300 bg-white px-4 py-3 shadow-sm outline-none transition focus:border-emerald-700 focus:ring-2 focus:ring-emerald-100">
                    <p class="mt-1 text-xs text-slate-500">Up to {{ $product['max_participants'] }} travelers per booking.</p>
                    @error('participants')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
                </div>
                @if ($product['car_charter_enabled'])
                    <fieldset class="space-y-2">
                        <legend class="mb-2 text-sm font-semibold">Choose your trip</legend>
                        <label class="flex cursor-pointer gap-3 rounded-xl border border-stone-300 p-4 has-[:checked]:border-emerald-700 has-[:checked]:bg-emerald-50">
                            <input type="radio" name="booking_option" value="daytrip" @checked(! $isCharter) required class="mt-1 accent-emerald-800">
                            <span><strong class="block text-sm">Day Trip</strong><span class="mt-1 block text-xs text-slate-600">The day trip package with its listed inclusions.</span></span>
                        </label>
                        <label class="flex cursor-pointer gap-3 rounded-xl border border-stone-300 p-4 has-[:checked]:border-emerald-700 has-[:checked]:bg-emerald-50">
                            <input type="radio" name="booking_option" value="car_charter" @checked($isCharter) required class="mt-1 accent-emerald-800">
                            <span><strong class="block text-sm">Car Charter Only</strong><span class="mt-1 block text-xs text-slate-600">Follows the day trip itinerary. Includes car, driver, fuel, and mineral water. Entrance tickets and activities are not included.</span></span>
                        </label>
                    </fieldset>
                    @error('booking_option')<p class="text-sm text-rose-700">{{ $message }}</p>@enderror
                    <noscript><p class="text-xs text-slate-500">The selected option and total will be confirmed at checkout.</p><style>[data-booking-price-details], [data-charter-price-details], [data-booking-mobile-label], [data-booking-mobile-unit], [data-active-mobile-discount], [data-booking-mobile-quote] { display: none; }</style></noscript>
                @endif
                <div data-booking-price data-unit-price-usd="{{ $previewUnitPrice }}" data-regular-unit-price-usd="{{ $product['regular_price'] }}" data-pricing-tiers="{{ json_encode($product['pricing_tiers'], JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) }}" data-charter-rates="{{ json_encode($product['car_charter_rates'], JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) }}" class="rounded-xl bg-stone-50 p-4 text-sm" aria-live="polite">
                    <div data-booking-price-details @if ($previewParticipants === false || $isCharter) hidden @endif>
                        @if ($product['pricing_tiers'])
                            <div data-booking-original-price-row @if ($previewPercentage === 0) hidden @endif class="flex justify-between gap-4 text-slate-600">
                                <span>Original price per traveler</span>
                                <x-price :amount="$product['regular_price']" :rate="$usdIdrRate" data-booking-original-unit class="line-through" />
                            </div>
                            <div data-booking-discounted-price-row @if ($previewPercentage === 0) hidden @endif class="mt-2 flex justify-between gap-4 text-emerald-800">
                                <span>Discounted price per traveler</span>
                                <x-price :amount="$previewUnitPrice" :rate="$usdIdrRate" data-booking-discounted-unit />
                            </div>
                        @endif
                        <div data-booking-regular-price-row @if ($previewPercentage > 0) hidden @endif class="flex justify-between gap-4 text-slate-600">
                            <span>Price per traveler</span>
                            <x-price :amount="$product['regular_price']" :rate="$usdIdrRate" data-booking-regular-unit />
                        </div>
                        <div class="mt-2 flex justify-between gap-4 text-slate-600">
                            <span>Travelers</span>
                            <span data-booking-traveler-count>{{ $previewParticipants === false ? '' : $previewParticipants }}</span>
                        </div>
                        @if ($product['pricing_tiers'])
                            <div data-booking-original-total-row @if ($previewPercentage === 0) hidden @endif class="mt-3 flex justify-between gap-4 text-slate-500">
                                <span>Original total</span>
                                <x-price :amount="$previewRegularTotal" :rate="$usdIdrRate" data-booking-regular-total class="line-through" />
                            </div>
                        @endif
                        <div class="mt-3 flex items-baseline justify-between gap-4 font-bold text-emerald-900">
                            <span>Total price</span>
                            <x-price :amount="$previewTotal" :rate="$usdIdrRate" data-booking-total class="text-xl" />
                        </div>
                        <p class="mt-2 text-xs text-slate-500">The total is rounded after currency conversion.</p>
                    </div>
                    @if ($product['car_charter_enabled'])
                        <div data-charter-price-details @if ($previewParticipants === false || ! $isCharter) hidden @endif>
                            <div class="flex justify-between gap-4 font-bold text-emerald-900">
                                <span>Total price per vehicle</span>
                                <x-price :amount="$charterPrice ?? '0.00'" :rate="$usdIdrRate" data-charter-total :hidden="$charterPrice === null" class="text-xl" />
                            </div>
                            <p data-charter-quote @if ($charterPrice !== null) hidden @endif class="mt-2 font-semibold text-amber-800">Price to be confirmed by our team</p>
                        </div>
                    @endif
                    <p data-booking-price-error @if ($previewParticipants !== false) hidden @endif class="text-rose-700">Enter a valid number of travelers to see the total.</p>
                    <noscript><p class="mt-2 text-xs text-slate-500">The total updates at checkout when you change the number of travelers.</p></noscript>
                </div>
                <button type="submit" class="w-full rounded-xl bg-emerald-900 px-5 py-4 font-bold text-white transition hover:bg-emerald-800">Checkout</button>
            </form>
        </aside>
    </section>

    @if ($product['review_count'] > 0)
        <section id="reviews" class="mx-auto w-full max-w-7xl scroll-mt-28 px-5 pb-12 lg:px-8">
            <div class="grid min-w-0 gap-6 lg:grid-cols-[minmax(180px,0.25fr)_minmax(0,1fr)]">
                <div class="h-fit rounded-3xl border border-stone-200 bg-white p-6 text-center shadow-sm">
                    <p class="text-sm font-bold uppercase tracking-wide text-emerald-800">Customer rating</p>
                    <p class="mt-3 text-5xl font-black tracking-tight text-slate-900">{{ number_format($product['rating'], 1) }}</p>
                    <x-rating :rating="$product['rating']" :count="$product['review_count']" class="mt-3 justify-center" />
                    <p class="mt-2 text-xs text-slate-500">Based on {{ $product['review_count'] }} review{{ $product['review_count'] === 1 ? '' : 's' }}</p>
                </div>

                <div class="min-w-0">
                    <h2 class="text-2xl font-black tracking-tight text-slate-900">Customer Reviews</h2>
                    <div class="mt-5 grid min-w-0 gap-4">
                        @foreach ($product['reviews'] as $review)
                            <article class="min-w-0 rounded-2xl border border-stone-200 bg-white p-5 shadow-sm">
                                <div class="flex items-start justify-between gap-4">
                                    <div>
                                        <p class="font-bold text-slate-900">{{ $review['customer_name'] }}</p>
                                        @if ($review['submitted_at'])
                                            <p class="mt-1 text-xs text-slate-500">{{ $review['submitted_at']->format('d M Y') }}</p>
                                        @endif
                                    </div>
                                    <span class="shrink-0 rounded-full bg-amber-50 px-2.5 py-1 text-xs font-bold text-amber-800">{{ $review['rating'] }} / 5</span>
                                </div>
                                @if ($review['comment'])
                                    <p class="mt-4 text-sm leading-7 text-slate-700">{{ $review['comment'] }}</p>
                                @endif
                            </article>
                        @endforeach
                    </div>
                </div>
            </div>
        </section>
    @endif

    @if ($product['itinerary'])
        <dialog data-itinerary-lightbox aria-label="Itinerary photo" class="m-auto max-h-[90vh] w-[min(90vw,60rem)] rounded-2xl bg-white p-4 shadow-2xl backdrop:bg-black/70">
            <div class="flex items-center justify-between gap-4">
                <p data-itinerary-lightbox-caption class="font-bold text-slate-900"></p>
                <button type="button" data-itinerary-lightbox-close aria-label="Close photo" class="rounded-lg px-3 py-2 text-xl font-bold hover:bg-stone-100">&times;</button>
            </div>
            <img data-itinerary-lightbox-image alt="" class="mx-auto max-h-[70vh] max-w-full object-contain">
            <div data-itinerary-lightbox-navigation>
                <div class="mt-3 flex justify-center gap-3">
                    <button type="button" data-itinerary-lightbox-previous class="rounded-lg border border-stone-300 px-4 py-2 font-semibold hover:bg-stone-100">Previous</button>
                    <button type="button" data-itinerary-lightbox-next class="rounded-lg border border-stone-300 px-4 py-2 font-semibold hover:bg-stone-100">Next</button>
                </div>
            </div>
        </dialog>
    @endif

    <div data-mobile-booking-bar inert class="fixed inset-x-0 bottom-0 z-40 translate-y-full border-t border-stone-200 bg-white p-4 shadow-lg transition-transform duration-300 ease-in-out motion-reduce:transition-none md:hidden">
        <div class="flex items-center justify-between gap-4">
            <div class="min-w-0">
                <div class="flex items-center gap-2">
                    <p data-booking-mobile-label class="text-xs text-slate-500">{{ $isCharter ? 'Price per vehicle' : 'Price '.$product['unit_label'] }}</p>
                    @if ($product['pricing_tiers'])
                        <span data-active-mobile-discount @if ($previewPercentage === 0 || $isCharter) hidden @endif class="rounded-full bg-amber-400 px-2 py-0.5 text-[10px] font-black text-emerald-950">
                            {{ rtrim(rtrim(number_format($previewPercentage, 2, '.', ''), '0'), '.') }}% OFF
                        </span>
                    @endif
                </div>
                <x-price :amount="$isCharter ? ($charterPrice ?? '0.00') : $previewUnitPrice" :rate="$usdIdrRate" data-booking-mobile-unit :hidden="$isCharter && $charterPrice === null" class="font-black text-emerald-900" />
                @if ($product['car_charter_enabled'])
                    <p data-booking-mobile-quote @if (! $isCharter || $charterPrice !== null) hidden @endif class="text-sm font-bold text-amber-800">Price to be confirmed</p>
                    <noscript><p class="text-sm font-bold text-emerald-900">See price at checkout</p></noscript>
                @endif
            </div>
            <a href="#booking" class="rounded-xl bg-emerald-900 px-5 py-3 text-sm font-bold text-white">Select date</a>
        </div>
    </div>
@endsection
