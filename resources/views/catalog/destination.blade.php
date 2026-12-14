@extends('layouts.storefront')

@section('title', $destination->name.' | '.config('app.name'))
@section('meta_description', $destination->short_description ?: 'Explore '.e($destination->name).' with Bali experiences.')

@section('content')
    <section class="bg-emerald-950 text-white">
        <div class="mx-auto w-full max-w-7xl px-5 py-10 lg:px-8 lg:py-14">
            <a href="{{ route('catalog.index') }}" class="text-sm font-bold text-emerald-200 transition hover:text-white">&larr; Back to destinations</a>

            <div class="mt-6 grid min-w-0 gap-8 lg:grid-cols-[minmax(0,1fr)_minmax(280px,0.8fr)] lg:items-end">
                <div id="overview" class="min-w-0 scroll-mt-28">
                    @if ($destination->region)
                        <p class="text-sm font-bold uppercase tracking-[0.18em] text-emerald-300">{{ $destination->region->name }}</p>
                    @endif
                    <h1 class="mt-2 text-4xl font-black tracking-tight sm:text-5xl">{{ $destination->name }}</h1>
                    @if ($destination->short_description)
                        <p class="mt-4 max-w-2xl text-lg leading-8 text-emerald-100">{{ $destination->short_description }}</p>
                    @endif
                </div>

                @if ($destination->thumbnail)
                    <img
                        src="{{ \App\Support\MediaUrl::for($destination->thumbnail) }}"
                        alt="{{ $destination->name }}"
                        class="h-64 w-full min-w-0 rounded-3xl object-cover shadow-xl sm:h-72"
                    >
                @endif
            </div>

            
        </div>
    </section>

    <main class="mx-auto w-full max-w-7xl min-w-0 px-5 py-12 lg:px-8 lg:py-16">
        <nav
            data-table-of-contents
            data-toc-mobile-header-offset
            aria-label="Table of contents"
            class="sticky top-[var(--toc-top-offset,65px)] z-40 mt-6 w-full min-w-0 overflow-hidden border-y border-stone-200 bg-white/95 py-1.5 backdrop-blur transition-[top] duration-300 ease-in-out motion-reduce:transition-none md:top-0"
        >
            <div
                data-toc-track
                class="flex w-full max-w-full touch-pan-x snap-x snap-mandatory items-center gap-1 overflow-x-auto overscroll-x-contain overflow-y-hidden [scrollbar-width:none] [&::-webkit-scrollbar]:hidden"
            >
                <a data-toc-link href="#overview" class="toc-link shrink-0 rounded-full px-2.5 py-1 text-xs font-bold text-slate-600 transition">Overview</a>
                @if ($descriptionHtml)
                    <a data-toc-link href="#description" class="toc-link shrink-0 rounded-full px-2.5 py-1 text-xs font-bold text-slate-600 transition">Description</a>
                @endif
                @if ($destination->gallery)
                    <a data-toc-link href="#gallery" class="toc-link shrink-0 rounded-full px-2.5 py-1 text-xs font-bold text-slate-600 transition">Gallery</a>
                @endif
                @if ($activities->isNotEmpty() || $daytrips->isNotEmpty())
                    <a data-toc-link href="#experiences" class="toc-link shrink-0 rounded-full px-2.5 py-1 text-xs font-bold text-slate-600 transition">Recommended Experiences</a>
                @endif
                @if ($transfers->isNotEmpty())
                    <a data-toc-link href="#transfers" class="toc-link shrink-0 rounded-full px-2.5 py-1 text-xs font-bold text-slate-600 transition">Transfers</a>
                @endif
            </div>
        </nav>
        @if ($descriptionHtml)
            <section id="description" class="scroll-mt-28">
                <div class="rich-text max-w-4xl text-slate-700">{!! $descriptionHtml !!}</div>
            </section>
        @endif

        @if ($destination->gallery)
            <section id="gallery" class="mt-12 scroll-mt-28">
                <p class="text-sm font-bold uppercase tracking-[0.18em] text-emerald-800">Destination photos</p>
                <h2 class="mt-2 text-3xl font-black tracking-tight">Gallery</h2>
                <div class="mt-6 grid min-w-0 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach (collect($destination->gallery)->filter()->unique() as $image)
                        <img
                            src="{{ \App\Support\MediaUrl::for($image) }}"
                            alt="{{ $destination->name }} gallery photo {{ $loop->iteration }}"
                            loading="lazy"
                            class="h-52 w-full min-w-0 rounded-2xl object-cover"
                        >
                    @endforeach
                </div>
            </section>
        @endif

        @if ($activities->isNotEmpty() || $daytrips->isNotEmpty())
            <section id="experiences" class="mt-12 scroll-mt-28">
                <p class="text-sm font-bold uppercase tracking-[0.18em] text-emerald-800">Book around {{ $destination->name }}</p>
                <h2 class="mt-2 text-3xl font-black tracking-tight">Recommended Experiences</h2>
                <div class="mt-6">
                    <x-catalog-product-grid
                        :products="$activities->concat($daytrips)"
                        :usd-idr-rate="$usdIdrRate"
                        empty-title="No related experiences found"
                        empty-message="Try exploring the complete catalog."
                    />
                </div>
            </section>
        @endif

        @if ($transfers->isNotEmpty())
            <section id="transfers" class="mt-12 scroll-mt-28">
                <p class="text-sm font-bold uppercase tracking-[0.18em] text-emerald-800">Convenient arrival options</p>
                <h2 class="mt-2 text-3xl font-black tracking-tight">Recommended Transfers</h2>
                <div class="mt-6 grid min-w-0 gap-5 md:grid-cols-2">
                    @foreach ($transfers as $transfer)
                        <article class="min-w-0 rounded-3xl border border-stone-200 bg-white p-6 shadow-sm">
                            <p class="text-xs font-bold uppercase tracking-wide text-emerald-800">{{ $transfer['type_label'] }}</p>
                            <h3 class="mt-2 text-xl font-black">{{ $transfer['title'] }}</h3>
                            <p class="mt-2 text-sm leading-6 text-slate-500">{{ $transfer['subtitle'] }}</p>
                            <div class="mt-5 flex items-end justify-between gap-4 border-t border-stone-100 pt-5">
                                <p class="text-lg font-black text-emerald-900">
                                    <x-price :amount="$transfer['price']" :rate="$usdIdrRate" />
                                </p>
                                <a href="{{ route('transfers.index') }}" class="shrink-0 font-bold text-emerald-800">View route &rarr;</a>
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif
    </main>
@endsection
