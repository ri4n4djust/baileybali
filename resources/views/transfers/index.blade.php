@extends('layouts.storefront')

@section('title', 'Bali Transfers | '.config('app.name'))

@section('content')
    @php
        $airportPickup = \App\Models\AirportTransfer::TYPE_AIRPORT_PICKUP;
        $airportDropoff = \App\Models\AirportTransfer::TYPE_AIRPORT_DROPOFF;
        $hotelToHotel = \App\Models\AirportTransfer::TYPE_HOTEL_TO_HOTEL;
        $selectedType = old('transfer_type', $airportPickup);
        $airportLocation = 'Ngurah Rai International Airport (DPS)';
    @endphp

    <section class="bg-emerald-950 text-white">
        <div class="mx-auto max-w-7xl px-5 py-16 lg:px-8 lg:py-20">
            <p class="text-sm font-bold uppercase tracking-[0.2em] text-emerald-300">Private Bali transfers</p>
            <h1 class="mt-3 text-4xl font-black tracking-tight sm:text-5xl">Plan your transfer</h1>
            <p class="mt-5 max-w-2xl leading-7 text-emerald-100">Choose a transfer type and your own locations. The vehicle list is informational; our team assigns a vehicle after reviewing your request.</p>
        </div>
    </section>

    <section class="mx-auto max-w-7xl px-5 py-12 lg:px-8 lg:py-16">
        <form
            id="transfer-booking-form"
            action="{{ route('transfer-bookings.store') }}"
            method="POST"
            data-place-search-url="{{ route('transfer-places.search') }}"
            data-route-price-url="{{ route('transfer-route-price') }}"
            class="grid items-start gap-8 lg:grid-cols-[1.2fr_0.8fr]"
        >
            @csrf
            <section class="min-w-0 overflow-hidden rounded-3xl border border-stone-200 bg-white shadow-sm">
                <div class="border-b border-stone-200 px-5 py-5 sm:px-6">
                    <h2 class="text-xl font-black">Transfer information</h2>
                    <p class="mt-1 text-sm text-slate-500">Vehicle and fare details are for reference only. Select your route in the booking form to confirm the applicable fare.</p>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[760px] text-left text-sm">
                        <thead class="bg-stone-50 text-xs uppercase tracking-wide text-slate-500">
                            <tr>
                                <th scope="col" class="px-4 py-3">Service</th>
                                <th scope="col" class="px-4 py-3">Vehicle information</th>
                                <th scope="col" class="px-4 py-3">Capacity</th>
                                <th scope="col" class="px-4 py-3">One-way price</th>
                                <th scope="col" class="px-4 py-3">Return price</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-100">
                            @forelse ($transfers as $transfer)
                                <tr>
                                    <td class="px-4 py-4">
                                        <span class="block font-bold text-slate-900">{{ $transfer['title'] }}</span>
                                        <span class="mt-1 block text-xs text-emerald-800">{{ $transfer['transfer_type_label'] }}</span>
                                    </td>
                                    <td class="px-4 py-4 text-slate-600">
                                        {{ $transfer['vehicle_type'] }}
                                        <span class="mt-1 block text-xs">{{ $transfer['max_luggage'] }} luggage bags</span>
                                    </td>
                                    <td class="px-4 py-4 text-slate-600">{{ $transfer['max_passengers'] }} passengers</td>
                                    <td class="whitespace-nowrap px-4 py-4 text-slate-600">
                                        <x-price :amount="$transfer['one_way_price']" :rate="$usdIdrRate" />
                                        <span class="mt-1 block text-xs">per vehicle</span>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-4 text-slate-600">
                                        <x-price :amount="$transfer['return_price']" :rate="$usdIdrRate" />
                                        <span class="mt-1 block text-xs">per vehicle</span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-5 py-8 text-center text-sm text-slate-500">
                                        Vehicle details will be confirmed by our team after you submit a request.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-stone-200 px-5 py-5 sm:px-6">
                    <h3 class="text-sm font-bold text-slate-900">Remarks / Terms &amp; Conditions</h3>
                    <ul class="mt-3 list-disc space-y-2 pl-5 text-sm leading-6 text-slate-600">
                        <li>Fares are per vehicle, not per person, and include the car, driver, gasoline, and parking fees.</li>
                        <li>Each car accommodates up to 4 passengers with luggage. Groups of more than 4 passengers require a different vehicle type and fare.</li>
                        <li>A surcharge of <x-price :amount="15" :rate="$usdIdrRate" /> per vehicle applies to pickups after 9:00 pm.</li>
                    </ul>
                </div>
            </section>

            <aside class="rounded-3xl border border-stone-200 bg-white p-6 shadow-lg sm:p-8 lg:sticky lg:top-8">
                <p class="text-sm font-bold uppercase tracking-[0.18em] text-emerald-800">Booking request</p>
                <h2 class="mt-2 text-2xl font-black">Choose your service and route</h2>
                <p class="mt-2 text-sm leading-6 text-slate-600">Choose your location from Google Maps. Its full address is matched against the transfer areas configured by our team.</p>

                <div class="mt-5 space-y-4">
                    <div>
                        <label for="transfer_type" class="mb-1.5 block text-sm font-semibold">Transfer type</label>
                        <select id="transfer_type" name="transfer_type" required class="w-full rounded-xl border border-stone-300 bg-white px-4 py-3 outline-none transition focus:border-emerald-700 focus:ring-2 focus:ring-emerald-100">
                            @foreach ($transferTypes as $type => $label)
                                <option value="{{ $type }}" @selected($selectedType === $type)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('transfer_type')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label class="block text-sm font-semibold">Route fare</label>
                        <p id="price-preview" class="mt-2 min-h-5 text-sm font-bold text-emerald-900" aria-live="polite">Choose a Google Maps location to check the fare.</p>
                        <p id="route-price-message" class="mt-1 text-sm text-amber-800" aria-live="polite"></p>
                        <input id="airport_transfer_id" name="airport_transfer_id" type="hidden" value="{{ old('airport_transfer_id') }}">
                        @error('airport_transfer_id')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div id="origin-place-group" class="relative" @if ($selectedType === $airportPickup) hidden @endif>
                            <label id="origin-label" for="origin-location" class="mb-1.5 block text-sm font-semibold">Pickup location</label>
                            <input id="origin-location" name="origin" value="{{ old('origin') }}" type="text" autocomplete="off" placeholder="Search a place or hotel" @disabled($selectedType === $airportPickup) @required($selectedType !== $airportPickup) data-place-input class="w-full rounded-xl border border-stone-300 px-4 py-3 outline-none transition focus:border-emerald-700 focus:ring-2 focus:ring-emerald-100">
                            <input id="origin-place-id" name="origin_place_id" type="hidden" value="{{ old('origin_place_id') }}" @disabled($selectedType === $airportPickup) data-place-id>
                            <div id="origin-suggestions" hidden class="absolute z-20 mt-1 max-h-60 w-full overflow-y-auto rounded-xl border border-stone-200 bg-white shadow-lg" role="listbox"></div>
                            <p id="origin-search-message" class="mt-1 text-xs text-slate-500">Choose a suggested location from Google Maps.</p>
                            @error('origin')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
                            @error('origin_place_id')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
                        </div>
                        <div id="origin-airport-group" @if ($selectedType !== $airportPickup) hidden @endif>
                            <span class="mb-1.5 block text-sm font-semibold">Pickup location</span>
                            <input id="origin-airport" name="origin" type="hidden" value="{{ $airportLocation }}" @disabled($selectedType !== $airportPickup)>
                            <p class="rounded-xl border border-stone-200 bg-stone-50 px-4 py-3 text-sm text-slate-600">{{ $airportLocation }}</p>
                        </div>

                        <div id="destination-place-group" class="relative" @if ($selectedType === $airportDropoff) hidden @endif>
                            <label id="destination-label" for="destination-location" class="mb-1.5 block text-sm font-semibold">Drop-off location</label>
                            <input id="destination-location" name="destination" value="{{ old('destination') }}" type="text" autocomplete="off" placeholder="Search a place or hotel" @disabled($selectedType === $airportDropoff) @required($selectedType !== $airportDropoff) data-place-input class="w-full rounded-xl border border-stone-300 px-4 py-3 outline-none transition focus:border-emerald-700 focus:ring-2 focus:ring-emerald-100">
                            <input id="destination-place-id" name="destination_place_id" type="hidden" value="{{ old('destination_place_id') }}" @disabled($selectedType === $airportDropoff) data-place-id>
                            <div id="destination-suggestions" hidden class="absolute z-20 mt-1 max-h-60 w-full overflow-y-auto rounded-xl border border-stone-200 bg-white shadow-lg" role="listbox"></div>
                            <p id="destination-search-message" class="mt-1 text-xs text-slate-500">Choose a suggested location from Google Maps.</p>
                            @error('destination')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
                            @error('destination_place_id')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
                        </div>
                        <div id="destination-airport-group" @if ($selectedType !== $airportDropoff) hidden @endif>
                            <span class="mb-1.5 block text-sm font-semibold">Drop-off location</span>
                            <input id="destination-airport" name="destination" type="hidden" value="{{ $airportLocation }}" @disabled($selectedType !== $airportDropoff)>
                            <p class="rounded-xl border border-stone-200 bg-stone-50 px-4 py-3 text-sm text-slate-600">{{ $airportLocation }}</p>
                        </div>
                    </div>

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
                    <fieldset>
                        <legend class="mb-2 text-sm font-semibold">Journey type</legend>
                        <label class="flex cursor-pointer gap-3 rounded-xl border border-stone-300 p-4 transition has-[:checked]:border-emerald-700 has-[:checked]:bg-emerald-50">
                            <input type="radio" name="journey_type" value="one_way" @checked(old('journey_type', 'one_way') === 'one_way') required class="mt-1 accent-emerald-800">
                            <span><strong class="block text-sm">One way</strong><span class="mt-1 block text-xs text-slate-500">Fare is based on your selected location.</span></span>
                        </label>
                        <label class="mt-2 flex cursor-pointer gap-3 rounded-xl border border-stone-300 p-4 transition has-[:checked]:border-emerald-700 has-[:checked]:bg-emerald-50">
                            <input type="radio" name="journey_type" value="return" @checked(old('journey_type') === 'return') required class="mt-1 accent-emerald-800">
                            <span><strong class="block text-sm">Return</strong><span class="mt-1 block text-xs text-slate-500">Return fare is retrieved from the same transfer route.</span></span>
                        </label>
                        @error('journey_type')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
                    </fieldset>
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
                        <input id="passengers" name="passengers" type="number" min="1" max="255" value="{{ old('passengers', 1) }}" required class="w-full rounded-xl border border-stone-300 px-4 py-3 outline-none transition focus:border-emerald-700 focus:ring-2 focus:ring-emerald-100">
                        <p class="mt-1 text-xs text-slate-500">Our team will assign a suitable vehicle after reviewing your request.</p>
                        @error('passengers')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
                    </div>
                    <div id="flight-number-group">
                        <label for="flight_number" class="mb-1.5 block text-sm font-semibold">Flight number (if relevant)</label>
                        <input id="flight_number" name="flight_number" value="{{ old('flight_number') }}" maxlength="40" class="w-full rounded-xl border border-stone-300 px-4 py-3 outline-none transition focus:border-emerald-700 focus:ring-2 focus:ring-emerald-100">
                        @error('flight_number')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="customer_note" class="mb-1.5 block text-sm font-semibold">Notes (optional)</label>
                        <textarea id="customer_note" name="customer_note" rows="3" maxlength="2000" class="w-full rounded-xl border border-stone-300 px-4 py-3 outline-none transition focus:border-emerald-700 focus:ring-2 focus:ring-emerald-100">{{ old('customer_note') }}</textarea>
                        @error('customer_note')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
                    </div>
                    <button id="submit-transfer-booking" type="submit" disabled class="w-full rounded-xl bg-emerald-900 px-5 py-4 font-bold text-white transition hover:bg-emerald-800 disabled:cursor-not-allowed disabled:bg-stone-400">Request transfer booking</button>
                    <p class="text-center text-xs text-slate-500">Your request is confirmed by our team before the vehicle is assigned.</p>
                </div>
            </aside>
        </form>
    </section>

    <script>
        (() => {
            const form = document.getElementById('transfer-booking-form');

            if (!form) {
                return;
            }

            const transferType = document.getElementById('transfer_type');
            const pricePreview = document.getElementById('price-preview');
            const routePriceMessage = document.getElementById('route-price-message');
            const airportTransferId = document.getElementById('airport_transfer_id');
            const submitButton = document.getElementById('submit-transfer-booking');
            const airportPickup = @json($airportPickup);
            const airportDropoff = @json($airportDropoff);
            const hotelToHotel = @json($hotelToHotel);
            const airportLocation = @json($airportLocation);
            let selectedFare = null;
            let priceLookupVersion = 0;

            const configureEndpoint = (name, isAirport) => {
                const placeGroup = document.getElementById(`${name}-place-group`);
                const airportGroup = document.getElementById(`${name}-airport-group`);
                const placeInput = placeGroup.querySelector('[data-place-input]');
                const placeIdInput = placeGroup.querySelector('[data-place-id]');
                const airportInput = airportGroup.querySelector('input[type="hidden"]');
                const label = document.getElementById(`${name}-label`);

                placeGroup.hidden = isAirport;
                airportGroup.hidden = !isAirport;
                placeInput.disabled = isAirport;
                placeInput.required = !isAirport;
                placeIdInput.disabled = isAirport;
                airportInput.disabled = !isAirport;

                if (label) {
                    label.textContent = transferType.value === hotelToHotel
                        ? (name === 'origin' ? 'Hotel / pickup location' : 'Hotel / drop-off location')
                        : (name === 'origin' ? 'Pickup location' : 'Drop-off location');
                }

                if (isAirport) {
                    airportInput.value = airportLocation;
                }
            };

            const updatePricePreview = () => {
                if (!selectedFare) {
                    delete pricePreview.dataset.currencyPrice;
                    delete pricePreview.dataset.priceUsd;
                    delete pricePreview.dataset.pricePrefix;
                    delete pricePreview.dataset.priceSuffix;
                    pricePreview.textContent = 'Choose a Google Maps location to check the fare.';

                    return;
                }
                const journeyType = form.querySelector('input[name="journey_type"]:checked')?.value;
                const price = journeyType === 'return'
                    ? selectedFare.return_price
                    : selectedFare.one_way_price;

                if (price !== null && typeof price !== 'undefined') {
                    pricePreview.dataset.currencyPrice = '';
                    pricePreview.dataset.priceUsd = String(price);
                    pricePreview.dataset.pricePrefix = 'Selected route fare: ';
                    pricePreview.dataset.priceSuffix = ' per vehicle';
                    pricePreview.textContent = `${pricePreview.dataset.pricePrefix}${window.BaileyCurrency.format(price)}${pricePreview.dataset.priceSuffix}`;

                    return;
                }

                delete pricePreview.dataset.currencyPrice;
                delete pricePreview.dataset.priceUsd;
                delete pricePreview.dataset.pricePrefix;
                delete pricePreview.dataset.priceSuffix;
                pricePreview.textContent = 'No fare is configured for this journey type.';
            };

            const clearMatchedFare = (message = '') => {
                priceLookupVersion++;
                selectedFare = null;
                airportTransferId.value = '';
                submitButton.disabled = true;
                routePriceMessage.textContent = message;
                updatePricePreview();
            };

            const lookupRoutePrice = async () => {
                const originPlaceId = transferType.value === airportPickup
                    ? null
                    : document.getElementById('origin-place-id').value;
                const destinationPlaceId = transferType.value === airportDropoff
                    ? null
                    : document.getElementById('destination-place-id').value;

                if ((transferType.value !== airportPickup && !originPlaceId)
                    || (transferType.value !== airportDropoff && !destinationPlaceId)) {
                    clearMatchedFare();

                    return;
                }

                const currentLookupVersion = ++priceLookupVersion;
                selectedFare = null;
                airportTransferId.value = '';
                submitButton.disabled = true;
                routePriceMessage.textContent = 'Checking the saved transfer fare…';
                updatePricePreview();

                try {
                    const url = new URL(form.dataset.routePriceUrl, window.location.origin);
                    url.searchParams.set('transfer_type', transferType.value);

                    if (originPlaceId) {
                        url.searchParams.set('origin_place_id', originPlaceId);
                    }

                    if (destinationPlaceId) {
                        url.searchParams.set('destination_place_id', destinationPlaceId);
                    }

                    const response = await fetch(url, {
                        headers: { Accept: 'application/json' },
                        credentials: 'same-origin',
                    });
                    const result = await response.json();

                    if (!response.ok) {
                        throw new Error(result.message || 'Unable to check this route fare.');
                    }

                    if (currentLookupVersion !== priceLookupVersion) {
                        return;
                    }

                    if (!result.matched) {
                        routePriceMessage.textContent = result.message;

                        return;
                    }

                    selectedFare = result;
                    airportTransferId.value = String(result.airport_transfer_id);
                    routePriceMessage.textContent = 'Fare found for this location.';
                    submitButton.disabled = false;
                    updatePricePreview();
                } catch (error) {
                    if (currentLookupVersion !== priceLookupVersion) {
                        return;
                    }

                    routePriceMessage.textContent = error instanceof Error
                        ? error.message
                        : 'Unable to check this route fare. Please try again.';
                }
            };

            const updateTransferType = () => {
                configureEndpoint('origin', transferType.value === airportPickup);
                configureEndpoint('destination', transferType.value === airportDropoff);
                document.getElementById('flight-number-group').hidden = transferType.value === hotelToHotel;
            };

            for (const group of document.querySelectorAll('[data-place-input]')) {
                const placeInput = group;
                const placeIdInput = placeInput.parentElement.querySelector('[data-place-id]');
                const suggestions = placeInput.parentElement.querySelector('[role="listbox"]');
                const message = placeInput.parentElement.querySelector('[id$="-search-message"]');
                let debounceTimer;
                let requestVersion = 0;

                placeInput.addEventListener('input', () => {
                    placeIdInput.value = '';
                    placeInput.setCustomValidity('');
                    clearMatchedFare();
                    clearTimeout(debounceTimer);
                    requestVersion++;
                    const currentRequestVersion = requestVersion;
                    const query = placeInput.value.trim();

                    if (query.length < 3) {
                        suggestions.replaceChildren();
                        suggestions.hidden = true;
                        message.textContent = 'Type at least 3 characters to search Google Maps.';

                        return;
                    }

                    message.textContent = 'Searching Google Maps…';
                    debounceTimer = setTimeout(async () => {
                        try {
                            const url = new URL(form.dataset.placeSearchUrl, window.location.origin);
                            url.searchParams.set('query', query);
                            const response = await fetch(url, {
                                headers: { Accept: 'application/json' },
                                credentials: 'same-origin',
                            });
                            const result = await response.json();

                            if (!response.ok) {
                                throw new Error(result.message || 'Location search failed.');
                            }

                            if (currentRequestVersion !== requestVersion) {
                                return;
                            }

                            suggestions.replaceChildren();

                            for (const place of result.suggestions) {
                                const option = document.createElement('button');
                                option.type = 'button';
                                option.className = 'block w-full px-4 py-3 text-left text-sm text-slate-700 hover:bg-emerald-50';
                                option.textContent = place.name;
                                option.setAttribute('role', 'option');
                                option.addEventListener('click', () => {
                                    placeInput.value = place.name;
                                    placeIdInput.value = place.place_id;
                                    placeInput.setCustomValidity('');
                                    suggestions.hidden = true;
                                    message.textContent = 'Location selected from Google Maps.';
                                    lookupRoutePrice();
                                });
                                suggestions.append(option);
                            }

                            suggestions.hidden = result.suggestions.length === 0;
                            message.textContent = result.suggestions.length > 0
                                ? 'Choose a suggested location from Google Maps.'
                                : 'No locations found. Try a different search.';
                        } catch (error) {
                            if (currentRequestVersion !== requestVersion) {
                                return;
                            }

                            suggestions.replaceChildren();
                            suggestions.hidden = true;
                            message.textContent = error instanceof Error
                                ? error.message
                                : 'Location search failed. Please try again.';
                        }
                    }, 350);
                });
            }

            transferType.addEventListener('change', () => {
                clearMatchedFare();

                for (const placeInput of form.querySelectorAll('[data-place-input]')) {
                    placeInput.value = '';
                    placeInput.setCustomValidity('');
                    placeInput.dispatchEvent(new Event('input'));
                }

                updateTransferType();
            });

            for (const journeyType of form.querySelectorAll('input[name="journey_type"]')) {
                journeyType.addEventListener('change', updatePricePreview);
            }

            form.addEventListener('submit', (event) => {
                for (const placeInput of form.querySelectorAll('[data-place-input]:not(:disabled)')) {
                    const placeIdInput = placeInput.parentElement.querySelector('[data-place-id]');

                    if (!placeIdInput.value) {
                        placeInput.setCustomValidity('Choose a location from the Google Maps suggestions.');
                        placeInput.reportValidity();
                        event.preventDefault();

                        return;
                    }
                }

                if (!airportTransferId.value) {
                    routePriceMessage.textContent = 'Choose locations with an active transfer fare before booking.';
                    event.preventDefault();
                }
            });

            updateTransferType();
            clearMatchedFare();

            const initialOriginPlaceId = document.getElementById('origin-place-id').value;
            const initialDestinationPlaceId = document.getElementById('destination-place-id').value;

            if ((transferType.value === airportPickup && initialDestinationPlaceId)
                || (transferType.value === airportDropoff && initialOriginPlaceId)
                || (transferType.value === hotelToHotel && initialOriginPlaceId && initialDestinationPlaceId)) {
                lookupRoutePrice();
            }
        })();
    </script>
@endsection
