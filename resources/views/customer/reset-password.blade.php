@extends('layouts.storefront')
@section('title', 'Reset password')
@section('content')
<section class="mx-auto max-w-md px-5 py-12">
    <h1 class="text-3xl font-bold">Reset password</h1>
    @if ($errors->any()) <p class="mt-4 text-red-700">{{ $errors->first() }}</p> @endif
    <form method="POST" action="{{ route('customer.password.update') }}" class="mt-6 grid gap-4">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <label class="grid gap-1">Email<input class="rounded-lg border border-stone-300" type="email" name="email" value="{{ old('email', $email) }}" required></label>
        <label class="grid gap-1">New password<input class="rounded-lg border border-stone-300" type="password" name="password" required autocomplete="new-password"></label>
        <label class="grid gap-1">Confirm password<input class="rounded-lg border border-stone-300" type="password" name="password_confirmation" required autocomplete="new-password"></label>
        <button class="rounded-lg bg-emerald-800 px-4 py-3 font-semibold text-white">Reset password</button>
    </form>
</section>
@endsection
