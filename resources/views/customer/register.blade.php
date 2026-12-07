@extends('layouts.storefront')
@section('title', 'Create account')
@section('content')
<section class="mx-auto max-w-md px-5 py-12">
    <h1 class="text-3xl font-bold">Create account</h1>
    @if ($errors->any()) <p class="mt-4 text-red-700">{{ $errors->first() }}</p> @endif
    <form method="POST" action="{{ route('customer.register.store') }}" class="mt-6 grid gap-4">
        @csrf
        <label class="grid gap-1">Name<input class="rounded-lg border border-stone-300" name="name" value="{{ old('name') }}" required autocomplete="name"></label>
        <label class="grid gap-1">Email<input class="rounded-lg border border-stone-300" type="email" name="email" value="{{ old('email') }}" required autocomplete="email"></label>
        <label class="grid gap-1">Password<input class="rounded-lg border border-stone-300" type="password" name="password" required autocomplete="new-password"></label>
        <label class="grid gap-1">Confirm password<input class="rounded-lg border border-stone-300" type="password" name="password_confirmation" required autocomplete="new-password"></label>
        <button class="rounded-lg bg-emerald-800 px-4 py-3 font-semibold text-white">Create account</button>
    </form>
    <a class="mt-4 block text-emerald-800" href="{{ route('login') }}">Already have an account? Login</a>
    <p class="mt-3 text-sm text-slate-600">Booked as a guest? <a class="font-semibold text-emerald-800" href="{{ route('customer.password.request') }}">Set your password</a> using the email from your booking.</p>
</section>
@endsection
