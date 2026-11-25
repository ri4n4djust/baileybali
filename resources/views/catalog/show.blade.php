<div>
    <!-- Simplicity is the consequence of refined emotions. - Jean D'Alembert -->
</div>
@extends('layouts.storefront')

@section('title', $product['title'].' | '.config('app.name'))
@section('meta_description', $product['description'] ?: 'Book '.$product['title'].' in Bali.')

@section('content')
    <div class="mx-auto max-w-7xl px-5 py-8 lg:px-8">
        <a href="{{ route('catalog.index') }}" class="text-sm font-bold text-emerald-800 hover:text-emerald-950">&larr; Back to catalog</a>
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
                                    <span class="text-sm leading-6 text-slate-700"><strong>{{ $item['title'] }}</strong>@if ($item['notes'])<br>{{ $item['notes'] }}@endif</span>
                                </li>
                            @endforeach
                        </ol>
                    </div>
                @endif
            </div>
        </div>

        <aside class="h-fit rounded-3xl border border-stone-200 bg-white p-6 shadow-lg sm:p-8 lg:sticky lg:top-8">
            <p class="text-sm font-bold uppercase tracking-[0.18em] text-emerald-800">Book now</p>
            <h2 class="mt-2 text-2xl font-black">Plan your trip</h2>
            <p class="mt-2 text-sm leading-6 text-slate-600">Complete the form below. The order total is calculated from the catalog price when you submit your booking.</p>

            <form action="{{ route('orders.store', ['type' => $product['type'], 'slug' => $product['slug']]) }}" method="POST" class="mt-6 space-y-4">
                @csrf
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
                        <label for="service_date" class="mb-1.5 block text-sm font-semibold">Service date</label>
                        <input id="service_date" name="service_date" type="date" min="{{ now()->toDateString() }}" value="{{ old('service_date') }}" required class="w-full rounded-xl border border-stone-300 px-4 py-3 outline-none transition focus:border-emerald-700 focus:ring-2 focus:ring-emerald-100">
                        @error('service_date')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="participants" class="mb-1.5 block text-sm font-semibold">{{ $product['type'] === 'transfer' ? 'Number of passengers' : 'Number of participants' }}</label>
                        <input id="participants" name="participants" type="number" min="1" max="{{ $product['max_participants'] }}" value="{{ old('participants', 1) }}" required class="w-full rounded-xl border border-stone-300 px-4 py-3 outline-none transition focus:border-emerald-700 focus:ring-2 focus:ring-emerald-100">
                        <p class="mt-1 text-xs text-slate-500">{{ $product['type'] === 'transfer' ? 'Up to '.$product['max_participants'].' passengers for this vehicle.' : 'Up to 30 participants per booking.' }}</p>
                        @error('participants')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
                    </div>
                </div>
                <div>
                    <p class="mb-2 text-sm font-semibold">Payment option</p>
                    <label class="flex cursor-pointer gap-3 rounded-xl border border-stone-300 p-4 transition has-[:checked]:border-emerald-700 has-[:checked]:bg-emerald-50">
                        <input type="radio" name="payment_option" value="deposit" @checked(old('payment_option', 'deposit') === 'deposit') required class="mt-1 accent-emerald-800">
                        <span><strong class="block text-sm">Pay a 30% deposit</strong><span class="mt-1 block text-xs text-slate-500">The deposit is calculated from the total. Our team will send payment instructions after confirming your booking.</span></span>
                    </label>
                    <label class="mt-2 flex cursor-pointer gap-3 rounded-xl border border-stone-300 p-4 transition has-[:checked]:border-emerald-700 has-[:checked]:bg-emerald-50">
                        <input type="radio" name="payment_option" value="pay_later" @checked(old('payment_option') === 'pay_later') class="mt-1 accent-emerald-800">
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
        </aside>
    </section>
@endsection
