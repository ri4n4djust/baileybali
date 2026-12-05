@extends('layouts.storefront')

@section('title', 'Checkout | '.$product['title'].' | '.config('app.name'))

@section('content')
    <div class="mx-auto max-w-3xl px-5 py-8 lg:px-8">
        <a href="{{ route('products.show', ['type' => $product['type'], 'slug' => $product['slug'], 'service_date' => $selection['service_date'], 'participants' => $selection['participants'], 'booking_option' => $selection['booking_option']]) }}#booking" class="text-sm font-bold text-emerald-800 hover:text-emerald-950">&larr; Back to availability</a>

        <h1 class="mt-6 text-3xl font-black">Checkout</h1>
        <div class="mt-6 rounded-3xl border border-stone-200 bg-white p-6 shadow-lg sm:p-8">
            <h2 class="text-xl font-bold">{{ $product['title'] }}</h2>
            <p class="mt-2 text-sm text-slate-600">{{ $selection['service_date'] }} &middot; {{ $selection['participants'] }} traveler(s)</p>
            @if ($product['type'] === 'daytrip')
                <p class="mt-2 text-sm font-bold">{{ \App\Models\Order::BOOKING_OPTIONS[$selection['booking_option']] }}</p>
                @if ($selection['booking_option'] === 'car_charter')
                    <p class="mt-1 text-sm text-slate-600">Follows the day trip itinerary. Includes car, driver, fuel, and mineral water; entrance tickets and activities are excluded.</p>
                @endif
            @endif
            <p class="mt-4 text-sm text-slate-600">Total price</p>
            @if ($total !== null)
                <x-price :amount="$total" :rate="$usdIdrRate" class="text-2xl font-black text-emerald-900" />
                <p class="mt-2 text-xs text-slate-500">The final total is calculated from the current catalog price when you submit your booking.</p>
            @else
                <p class="text-lg font-bold text-amber-800">Price to be confirmed by our team</p>
            @endif

            <form action="{{ route('orders.store', ['type' => $product['type'], 'slug' => $product['slug']]) }}" method="POST" class="mt-6 space-y-4">
                @csrf
                <input type="hidden" name="service_date" value="{{ $selection['service_date'] }}">
                <input type="hidden" name="participants" value="{{ $selection['participants'] }}">
                @if ($product['type'] === 'daytrip')
                    <input type="hidden" name="booking_option" value="{{ $selection['booking_option'] }}">
                @endif
                @error('service_date')<p class="text-sm text-rose-700">{{ $message }} Please return to availability to select another date.</p>@enderror
                @error('participants')<p class="text-sm text-rose-700">{{ $message }} Please return to availability to update the number of travelers.</p>@enderror
                @error('booking_option')<p class="text-sm text-rose-700">{{ $message }} Please return to availability.</p>@enderror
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
                <div>
                    <p class="mb-2 text-sm font-semibold">Payment option</p>
                    @if ($total !== null)
                        <label class="flex cursor-pointer gap-3 rounded-xl border border-stone-300 p-4 transition has-[:checked]:border-emerald-700 has-[:checked]:bg-emerald-50">
                            <input type="radio" name="payment_option" value="deposit" @checked(old('payment_option', 'deposit') === 'deposit') required class="mt-1 accent-emerald-800">
                            <span><strong class="block text-sm">Pay a 30% deposit</strong><span class="mt-1 block text-xs text-slate-500">The deposit is calculated from the total. Our team will send payment instructions after confirming your booking.</span></span>
                        </label>
                    @endif
                    <label class="mt-2 flex cursor-pointer gap-3 rounded-xl border border-stone-300 p-4 transition has-[:checked]:border-emerald-700 has-[:checked]:bg-emerald-50">
                        <input type="radio" name="payment_option" value="pay_later" @checked($total === null || old('payment_option') === 'pay_later') required class="mt-1 accent-emerald-800">
                        <span><strong class="block text-sm">Pay later</strong><span class="mt-1 block text-xs text-slate-500">No upfront payment is required. Arrange payment with our team later.</span></span>
                    </label>
                    @error('payment_option')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
                    <p class="mt-3 text-xs leading-5 text-slate-500">Online gateway payments are unavailable until a provider is selected.</p>
                </div>
                <div>
                    <label for="customer_note" class="mb-1.5 block text-sm font-semibold">Notes (optional)</label>
                    <textarea id="customer_note" name="customer_note" rows="3" maxlength="2000" class="w-full rounded-xl border border-stone-300 px-4 py-3 outline-none transition focus:border-emerald-700 focus:ring-2 focus:ring-emerald-100">{{ old('customer_note') }}</textarea>
                    @error('customer_note')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
                </div>
                <button type="submit" class="w-full rounded-xl bg-emerald-900 px-5 py-4 font-bold text-white transition hover:bg-emerald-800">Submit booking</button>
                <p class="text-center text-xs text-slate-500">You will not be charged until our team confirms your booking.</p>
            </form>
        </div>
    </div>
@endsection
