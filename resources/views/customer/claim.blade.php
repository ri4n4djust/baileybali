@extends('layouts.storefront')
@section('title', 'Confirm booking')
@section('content')
<section class="mx-auto max-w-md px-5 py-12">
    <h1 class="text-3xl font-bold">Confirm booking</h1>
    <p class="mt-4">Add this booking to your account?</p>
    <form method="POST" action="{{ request()->fullUrl() }}" class="mt-6">
        @csrf
        <button class="rounded-lg bg-emerald-800 px-4 py-3 font-semibold text-white">Confirm</button>
    </form>
</section>
@endsection
