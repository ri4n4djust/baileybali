@extends('layouts.storefront')
@section('title', 'Login')
@section('content')
@php($googleLoginAvailable = config('services.google.client_id') && config('services.google.client_secret') && config('services.google.redirect'))
<section class="mx-auto max-w-md px-5 py-12">
    <div class="rounded-2xl border border-stone-200 bg-white p-5 shadow-sm sm:p-8" data-account-tabs data-initial-tab="{{ ($trackingSearched ?? false) || $errors->getBag('tracking')->any() ? 'tracking' : 'login' }}">
        <div data-account-tab-list hidden>
            <div class="grid grid-cols-2 gap-2 rounded-xl bg-stone-100 p-1" role="tablist" aria-label="Login or track booking">
                <button id="login-tab" type="button" role="tab" aria-controls="login-panel" data-account-tab="login" class="rounded-lg px-3 py-3 text-sm font-semibold text-slate-600 transition aria-selected:bg-emerald-800 aria-selected:text-white">Login</button>
                <button id="tracking-tab" type="button" role="tab" aria-controls="tracking-panel" data-account-tab="tracking" class="rounded-lg px-3 py-3 text-sm font-semibold text-slate-600 transition aria-selected:bg-emerald-800 aria-selected:text-white">Track booking</button>
            </div>
        </div>
        <div id="login-panel" role="tabpanel" aria-labelledby="login-tab" data-account-panel="login" class="mt-6">
            <h1 class="text-2xl font-bold">Login</h1>
            @if (session('status')) <p class="mt-4 text-emerald-800">{{ session('status') }}</p> @endif
            @if ($errors->any()) <p class="mt-4 text-red-700">{{ $errors->first() }}</p> @endif
            <form method="POST" action="{{ route('customer.login') }}" class="mt-6 grid gap-4">
                @csrf
                <label class="grid gap-1">Email<input class="rounded-lg border border-stone-300" type="email" name="email" value="{{ old('email') }}" required autocomplete="email"></label>
                <label class="grid gap-1">Password<input class="rounded-lg border border-stone-300" type="password" name="password" required autocomplete="current-password"></label>
                <label><input type="checkbox" name="remember" value="1"> Remember me</label>
                <div class="grid grid-cols-2 gap-3">
                    <button class="rounded-lg bg-emerald-800 px-3 py-3 font-semibold text-white" type="submit">Login</button>
                    @if ($googleLoginAvailable)
                        <a class="flex items-center justify-center rounded-lg border border-stone-300 px-3 py-3 text-center font-semibold" href="{{ route('customer.google') }}">Login with Google</a>
                    @else
                        <button class="rounded-lg border border-stone-300 px-3 py-3 font-semibold text-slate-400" type="button" disabled aria-describedby="google-login-status">Login with Google</button>
                    @endif
                </div>
                @unless ($googleLoginAvailable)
                    <p id="google-login-status" class="text-sm text-slate-600">Google login is currently unavailable.</p>
                @endunless
            </form>
            <div class="mt-6 flex justify-between text-sm text-emerald-800"><a href="{{ route('customer.password.request') }}">Forgot password?</a><a href="{{ route('customer.register') }}">Create account</a></div>
        </div>
        <div id="tracking-panel" role="tabpanel" aria-labelledby="tracking-tab" data-account-panel="tracking" class="mt-6">
            <h2 class="text-xl font-bold">Track booking or transfer</h2>
            <p class="mt-2 text-sm text-slate-600">Enter your booking or transfer number and the email used when booking.</p>
            <form method="POST" action="{{ route('booking-tracking') }}" class="mt-4 grid gap-4">
                @csrf
                <label class="grid gap-1">Booking or transfer number<input class="rounded-lg border border-stone-300" type="text" name="tracking_number" value="{{ old('tracking_number') }}" maxlength="255" required></label>
                @error('tracking_number', 'tracking') <p class="text-sm text-red-700">{{ $message }}</p> @enderror
                <label class="grid gap-1">Booking email<input class="rounded-lg border border-stone-300" type="email" name="tracking_email" value="{{ old('tracking_email') }}" maxlength="255" required autocomplete="email"></label>
                @error('tracking_email', 'tracking') <p class="text-sm text-red-700">{{ $message }}</p> @enderror
                <button class="rounded-lg bg-emerald-800 px-3 py-3 font-semibold text-white" type="submit">Track booking</button>
            </form>
            @if ($trackingSearched ?? false)
                @if ($trackingResult)
                    <div class="mt-6 rounded-lg bg-stone-100 p-4" role="status">
                        <h3 class="font-semibold">Booking status</h3>
                        <dl class="mt-3 grid gap-2 text-sm">
                            <div><dt class="font-semibold">Service</dt><dd>{{ $trackingResult['service'] }}</dd></div>
                            <div><dt class="font-semibold">Date</dt><dd>{{ $trackingResult['date'] }}</dd></div>
                            <div><dt class="font-semibold">Status</dt><dd>{{ $trackingResult['status'] }}</dd></div>
                        </dl>
                    </div>
                @else
                    <p class="mt-6 text-red-700" role="status">No booking found for that number and email.</p>
                @endif
            @endif
        </div>
    </div>
</section>
@endsection
