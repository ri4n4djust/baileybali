@extends('layouts.storefront')

@section('title', 'All Bali Experiences | '.config('app.name'))

@section('content')
    <section class="bg-emerald-950 text-white">
        <div class="mx-auto max-w-7xl px-5 py-14 lg:px-8 lg:py-18">
            <a href="{{ route('catalog.index') }}" class="text-sm font-bold text-emerald-200 transition hover:text-white">&larr; Back to home</a>
            <div class="mt-6 max-w-3xl">
                <p class="text-sm font-bold uppercase tracking-[0.22em] text-emerald-300">Complete travel catalog</p>
                <h1 class="mt-3 text-4xl font-black tracking-tight sm:text-5xl">All Bali experiences in one place.</h1>
                <p class="mt-4 text-lg leading-8 text-emerald-100">Search by destination or activity, choose your travel date, and open any package to book it.</p>
            </div>

            <form action="{{ route('catalog.all') }}" method="GET" class="mt-8 grid gap-4 rounded-3xl border border-white/15 bg-white p-4 shadow-xl sm:grid-cols-[1fr_0.65fr_auto] sm:items-end">
                <div>
                    <label for="catalog-query" class="mb-1.5 block text-sm font-bold text-slate-800">Place or activity</label>
                    <input
                        id="catalog-query"
                        name="q"
                        type="search"
                        value="{{ $query }}"
                        list="catalog-page-suggestions"
                        maxlength="100"
                        autocomplete="off"
                        placeholder="Try Ubud, Nusa Penida, or rafting"
                        class="w-full rounded-xl border border-stone-300 bg-white px-4 py-3 text-slate-900 outline-none transition focus:border-emerald-700 focus:ring-2 focus:ring-emerald-100"
                    >
                    <datalist id="catalog-page-suggestions">
                        @foreach ($searchSuggestions as $suggestion)
                            <option value="{{ $suggestion }}"></option>
                        @endforeach
                    </datalist>
                </div>
                <div>
                    <label for="catalog-date" class="mb-1.5 block text-sm font-bold text-slate-800">Travel date</label>
                    <input
                        id="catalog-date"
                        name="date"
                        type="date"
                        value="{{ $selectedDate }}"
                        min="{{ now()->toDateString() }}"
                        class="w-full rounded-xl border border-stone-300 bg-white px-4 py-3 text-slate-900 outline-none transition focus:border-emerald-700 focus:ring-2 focus:ring-emerald-100"
                    >
                </div>
                <button type="submit" class="inline-flex h-12 items-center justify-center gap-2 rounded-xl bg-amber-300 px-5 font-bold text-emerald-950 transition hover:bg-amber-200">
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                        <circle cx="11" cy="11" r="7" />
                        <path d="m16 16 4 4" />
                    </svg>
                    Search
                </button>
            </form>
        </div>
    </section>

    <section class="mx-auto max-w-7xl px-5 py-14 lg:px-8 lg:py-18">
        <div class="mb-8 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-sm font-bold uppercase tracking-[0.2em] text-emerald-800">
                    {{ $products->count() }} {{ $products->count() === 1 ? 'experience' : 'experiences' }}
                </p>
                <h2 class="mt-2 text-3xl font-black tracking-tight">
                    @if ($query)
                        Results for "{{ $query }}"
                    @else
                        Explore every package
                    @endif
                </h2>
            </div>
            @if ($query !== '' || $selectedDate !== '')
                <a href="{{ route('catalog.all') }}" class="font-bold text-emerald-800 transition hover:text-emerald-950">Clear filters</a>
            @endif
        </div>

        <x-catalog-product-grid :products="$products" :usd-idr-rate="$usdIdrRate" :selected-date="$selectedDate" />
    </section>
@endsection
