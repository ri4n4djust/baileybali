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

    <section class="mx-auto grid max-w-7xl gap-10 px-5 pb-12 lg:grid-cols-[1fr_0.8fr] lg:px-8">
        <div>
            @if ($product['image'])
                <img src="{{ $product['image'] }}" alt="{{ $product['title'] }}" class="h-80 w-full rounded-3xl object-cover sm:h-[28rem]">
            @else
                <div class="flex h-80 items-end rounded-3xl bg-gradient-to-br from-emerald-800 via-teal-700 to-amber-500 p-8 sm:h-[28rem]">
                    <span class="text-4xl font-black text-white">{{ $product['type_label'] }}</span>
                </div>
            @endif
            <div class="mt-8">
                <span class="rounded-full bg-emerald-100 px-3 py-1 text-xs font-bold uppercase tracking-wide text-emerald-900">{{ $product['type_label'] }}</span>
                <h1 class="mt-4 text-3xl font-black leading-tight tracking-tight sm:text-5xl">{{ $product['title'] }}</h1>
                <x-rating class="mt-4" />
                @if ($product['subtitle'])
                    <p class="mt-3 text-lg text-slate-500">{{ $product['subtitle'] }}</p>
                @endif
                <div class="mt-6 flex items-baseline gap-3">
                    <x-price :amount="$product['price']" :rate="$usdIdrRate" class="text-2xl font-black text-emerald-900" />
                    <span class="text-sm text-slate-500">{{ $product['unit_label'] }}</span>
                    @if ($product['has_discount'])
                        <x-price :amount="$product['regular_price']" :rate="$usdIdrRate" class="text-sm text-slate-400 line-through" />
                    @endif
                </div>
                @if ($product['description'])
                    <div class="mt-7 whitespace-pre-line leading-7 text-slate-700">{{ $product['description'] }}</div>
                @endif

                @if ($product['inclusions'])
                    <div class="mt-8">
                        <h2 class="text-lg font-bold">Included</h2>
                        <ul class="mt-3 grid gap-2 sm:grid-cols-2">
                            @foreach ($product['inclusions'] as $inclusion)
                                <li class="rounded-xl bg-white px-4 py-3 text-sm text-slate-700 shadow-sm"><span aria-hidden="true" class="mr-2 font-bold text-emerald-700">+</span>{{ $inclusion }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if ($product['exclusions'])
                    <div class="mt-6">
                        <h2 class="text-lg font-bold">Not included</h2>
                        <ul class="mt-3 grid gap-2 sm:grid-cols-2">
                            @foreach ($product['exclusions'] as $exclusion)
                                <li class="rounded-xl bg-white px-4 py-3 text-sm text-slate-700 shadow-sm"><span aria-hidden="true" class="mr-2 font-bold text-slate-400">-</span>{{ $exclusion }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if ($product['itinerary'])
                    <div class="mt-8">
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

        <aside id="booking" class="h-fit scroll-mt-24 rounded-3xl border border-stone-200 bg-white p-6 shadow-lg sm:p-8 lg:sticky lg:top-8">
            <p class="text-sm font-bold uppercase tracking-[0.18em] text-emerald-800">Check availability</p>
            <h2 class="mt-2 text-2xl font-black">Plan your trip</h2>
            <p class="mt-2 text-sm leading-6 text-slate-600">Choose your date and number of travelers to see the total price.</p>

            <form action="{{ route('orders.create', ['type' => $product['type'], 'slug' => $product['slug']]) }}" method="GET" class="mt-6 space-y-4">
                <div>
                    <label for="service_date" class="mb-1.5 block text-sm font-semibold">Service date</label>
                    <input id="service_date" name="service_date" type="date" min="{{ now()->toDateString() }}" value="{{ old('service_date', $selectedDate) }}" required class="w-full rounded-xl border border-stone-300 px-4 py-3 outline-none transition focus:border-emerald-700 focus:ring-2 focus:ring-emerald-100">
                    @error('service_date')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="participants" class="mb-1.5 block text-sm font-semibold">Number of travelers</label>
                    <input id="participants" name="participants" type="number" min="1" max="{{ $product['max_participants'] }}" value="{{ old('participants', $selectedParticipants) }}" required class="w-full rounded-xl border border-stone-300 px-4 py-3 outline-none transition focus:border-emerald-700 focus:ring-2 focus:ring-emerald-100">
                    <p class="mt-1 text-xs text-slate-500">Up to {{ $product['max_participants'] }} travelers per booking.</p>
                    @error('participants')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
                </div>
                @php
                    $previewParticipants = filter_var(old('participants', $selectedParticipants), FILTER_VALIDATE_INT, [
                        'options' => ['min_range' => 1, 'max_range' => $product['max_participants']],
                    ]);
                    $converter = app(\App\Services\CurrencyConverter::class);
                    $previewTotal = $previewParticipants === false
                        ? $product['price']
                        : $converter->fromMinorUnits($converter->toMinorUnits($product['price']) * $previewParticipants);
                    $previewRegularTotal = $previewParticipants === false
                        ? $product['regular_price']
                        : $converter->fromMinorUnits($converter->toMinorUnits($product['regular_price']) * $previewParticipants);
                @endphp
                <div data-booking-price data-unit-price-usd="{{ $product['price'] }}" data-regular-unit-price-usd="{{ $product['regular_price'] }}" class="rounded-xl bg-stone-50 p-4 text-sm" aria-live="polite">
                    <div data-booking-price-details @if ($previewParticipants === false) hidden @endif>
                        @if ($product['has_discount'])
                            <div class="flex justify-between gap-4 text-slate-600">
                                <span>Original price per traveler</span>
                                <x-price :amount="$product['regular_price']" :rate="$usdIdrRate" class="line-through" />
                            </div>
                            <div class="mt-2 flex justify-between gap-4 text-emerald-800">
                                <span>Discounted price per traveler</span>
                                <x-price :amount="$product['price']" :rate="$usdIdrRate" />
                            </div>
                        @else
                            <div class="flex justify-between gap-4 text-slate-600">
                                <span>Price per traveler</span>
                                <x-price :amount="$product['price']" :rate="$usdIdrRate" />
                            </div>
                        @endif
                        <div class="mt-2 flex justify-between gap-4 text-slate-600">
                            <span>Travelers</span>
                            <span data-booking-traveler-count>{{ $previewParticipants === false ? '' : $previewParticipants }}</span>
                        </div>
                        @if ($product['has_discount'])
                            <div class="mt-3 flex justify-between gap-4 text-slate-500">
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
                    <p data-booking-price-error @if ($previewParticipants !== false) hidden @endif class="text-rose-700">Enter a valid number of travelers to see the total.</p>
                    <noscript><p class="mt-2 text-xs text-slate-500">The total updates at checkout when you change the number of travelers.</p></noscript>
                </div>
                <button type="submit" class="w-full rounded-xl bg-emerald-900 px-5 py-4 font-bold text-white transition hover:bg-emerald-800">Check availability</button>
            </form>
        </aside>
    </section>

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
            <div>
                <p class="text-xs text-slate-500">Price {{ $product['unit_label'] }}</p>
                <x-price :amount="$product['price']" :rate="$usdIdrRate" class="font-black text-emerald-900" />
            </div>
            <a href="#booking" class="rounded-xl bg-emerald-900 px-5 py-3 text-sm font-bold text-white">Select date</a>
        </div>
    </div>
@endsection
