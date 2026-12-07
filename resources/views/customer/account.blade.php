@extends('layouts.storefront')
@section('title', 'My Account')
@section('content')
<section class="mx-auto max-w-4xl px-5 py-12">
    <div class="flex items-center justify-between gap-4">
        <h1 class="text-3xl font-bold">My Account</h1>
        <form method="POST" action="{{ route('customer.logout') }}">@csrf<button class="text-sm font-semibold text-emerald-800">Logout</button></form>
    </div>
    @if (session('status')) <p class="mt-4 text-emerald-800">{{ session('status') }}</p> @endif
    @if ($errors->any()) <p class="mt-4 text-red-700">{{ $errors->first() }}</p> @endif
    <div class="mt-8 grid gap-8 md:grid-cols-2">
        <form method="POST" action="{{ route('customer.account.update') }}" class="grid content-start gap-4 rounded-xl border border-stone-200 bg-white p-5">
            @csrf @method('PATCH')
            <h2 class="text-xl font-bold">Profile</h2>
            <label class="grid gap-1">Name<input class="rounded-lg border border-stone-300" name="name" value="{{ old('name', $customer->name) }}" required></label>
            <p>Email: {{ $customer->email }}</p>
            <label class="grid gap-1">Phone<input class="rounded-lg border border-stone-300" name="phone" type="tel" maxlength="40" value="{{ old('phone', $customer->phone) }}" autocomplete="tel"></label>
            <button class="rounded-lg bg-emerald-800 px-4 py-2 font-semibold text-white">Save profile</button>
        </form>
        <form method="POST" action="{{ route('customer.account.password') }}" class="grid content-start gap-4 rounded-xl border border-stone-200 bg-white p-5">
            @csrf @method('PUT')
            <h2 class="text-xl font-bold">Password</h2>
            @if ($customer->password)<label class="grid gap-1">Current password<input class="rounded-lg border border-stone-300" type="password" name="current_password" required autocomplete="current-password"></label>@endif
            <label class="grid gap-1">New password<input class="rounded-lg border border-stone-300" type="password" name="password" required autocomplete="new-password"></label>
            <label class="grid gap-1">Confirm password<input class="rounded-lg border border-stone-300" type="password" name="password_confirmation" required autocomplete="new-password"></label>
            <button class="rounded-lg bg-emerald-800 px-4 py-2 font-semibold text-white">Save password</button>
        </form>
    </div>
    <h2 class="mt-10 text-2xl font-bold">Booking history</h2>
    <div class="mt-4 grid gap-3">
        @forelse ($orders as $order)
            <div class="rounded-lg border border-stone-200 bg-white p-4"><strong>{{ $order->product_name }}</strong><p>{{ $order->order_number }} · {{ $order->service_date?->format('d M Y') }} · {{ \App\Models\Order::ORDER_STATUSES[$order->order_status] ?? $order->order_status }}</p></div>
        @empty
            <p class="text-slate-600">No product bookings yet.</p>
        @endforelse
        @forelse ($transfers as $transfer)
            <div class="rounded-lg border border-stone-200 bg-white p-4"><strong>{{ $transfer->transfer_name }}</strong><p>{{ $transfer->booking_number }} · {{ $transfer->service_date?->format('d M Y') }} · {{ \App\Models\AirportTransferBooking::STATUSES[$transfer->status] ?? $transfer->status }}</p></div>
        @empty
            <p class="text-slate-600">No transfer bookings yet.</p>
        @endforelse
    </div>
    <form method="POST" action="{{ route('customer.claim.request') }}" class="mt-8 grid max-w-md gap-3 rounded-xl border border-stone-200 bg-white p-5">
        @csrf
        <h2 class="text-xl font-bold">Add an older booking</h2>
        <p class="text-sm text-slate-600">A confirmation link will be sent to the email address on the booking. Contact us if the booking has no email address.</p>
        <label class="grid gap-1">Booking number<input class="rounded-lg border border-stone-300" name="number" required></label>
        <button class="rounded-lg bg-emerald-800 px-4 py-2 font-semibold text-white">Send confirmation link</button>
    </form>
</section>
@endsection
