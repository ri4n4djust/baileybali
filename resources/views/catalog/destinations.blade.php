@extends('layouts.storefront')

@section('title', 'All Bali Destinations | '.config('app.name'))
@section('meta_description', 'Explore Bali destinations and discover related tours, day trips, and transfers.')

@section('content')
    <section class="bg-emerald-950 text-white">
        <div class="mx-auto max-w-7xl px-5 py-14 lg:px-8 lg:py-18">
            <a href="{{ route('catalog.index') }}" class="text-sm font-bold text-emerald-200 transition hover:text-white">&larr; Back to home</a>
            <div class="mt-6 max-w-3xl">
                <p class="text-sm font-bold uppercase tracking-[0.22em] text-emerald-300">Where to go</p>
                <h1 class="mt-3 text-4xl font-black tracking-tight sm:text-5xl">{{ $selectedRegion ? 'Explore destinations in '.$selectedRegion->name : 'Explore all destinations' }}</h1>
                <p class="mt-4 text-lg leading-8 text-emerald-100">Discover Bali places and open destination guides with recommended experiences and transfers.</p>
            </div>
        </div>
    </section>

    <section class="mx-auto max-w-7xl px-5 py-12 lg:px-8 lg:py-16">
        @if ($destinations->isEmpty())
            <div class="rounded-3xl border border-dashed border-stone-300 bg-white px-6 py-16 text-center">
                <p class="text-lg font-bold text-slate-800">Destinations are being prepared</p>
                <p class="mt-2 text-slate-500">{{ $selectedRegion ? 'No destinations are available in this region yet.' : 'Please check back soon.' }}</p>
            </div>
        @else
            <div class="grid min-w-0 gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($destinations as $destination)
                    <article class="group min-w-0 overflow-hidden rounded-3xl border border-stone-200 bg-white shadow-sm transition hover:-translate-y-1 hover:shadow-xl">
                        <a href="{{ route('destinations.show', ['destination' => $destination['slug']]) }}" class="block">
                            @if ($destination['image'])
                                <img
                                    src="{{ $destination['image'] }}"
                                    alt="{{ $destination['name'] }}"
                                    loading="lazy"
                                    class="h-56 w-full object-cover transition duration-500 group-hover:scale-[1.02]"
                                >
                            @else
                                <div class="grid h-56 place-items-center bg-gradient-to-br from-emerald-800 via-teal-700 to-amber-500 text-white">
                                    <span class="text-3xl font-black">{{ $destination['name'] }}</span>
                                </div>
                            @endif

                            <div class="p-6">
                                @if ($destination['region'])
                                    <p class="text-xs font-bold uppercase tracking-wide text-emerald-800">{{ $destination['region'] }}</p>
                                @endif
                                <h2 class="mt-2 text-2xl font-black text-slate-900">{{ $destination['name'] }}</h2>
                                @if ($destination['description'])
                                    <p class="mt-3 line-clamp-3 text-sm leading-6 text-slate-600">{{ $destination['description'] }}</p>
                                @endif
                                <span class="mt-5 inline-flex items-center gap-2 font-bold text-emerald-800">
                                    Explore destination <span class="transition group-hover:translate-x-1" aria-hidden="true">&rarr;</span>
                                </span>
                            </div>
                        </a>
                    </article>
                @endforeach
            </div>
        @endif
    </section>
@endsection
