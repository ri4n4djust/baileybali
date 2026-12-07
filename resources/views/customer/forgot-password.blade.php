@extends('layouts.storefront')
@section('title', 'Forgot password')
@section('content')
<section class="mx-auto max-w-md px-5 py-12">
    <h1 class="text-3xl font-bold">Forgot password</h1>
    @if (session('status')) <p class="mt-4 text-emerald-800">{{ session('status') }}</p> @endif
    @if ($errors->any()) <p class="mt-4 text-red-700">{{ $errors->first() }}</p> @endif
    <form method="POST" action="{{ route('customer.password.email') }}" class="mt-6 grid gap-4">
        @csrf
        <label class="grid gap-1">Email<input class="rounded-lg border border-stone-300" type="email" name="email" required autocomplete="email"></label>
        <button class="rounded-lg bg-emerald-800 px-4 py-3 font-semibold text-white">Send reset link</button>
    </form>
</section>
@endsection
