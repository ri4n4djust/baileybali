@extends('layouts.storefront')

@section('title', 'Activities, Day Trips & Transfers in Bali | '.config('app.name'))

@section('content')
    <section class="relative overflow-hidden bg-emerald-950 text-white">
        <div class="absolute inset-0" data-hero-slideshow aria-hidden="true">
            @foreach ($slideImages as $image)
                <img src="{{ $image }}" alt="" data-hero-slide class="absolute inset-0 h-full w-full object-cover transition-opacity duration-1000 motion-reduce:transition-none {{ $loop->first ? 'opacity-100' : 'opacity-0' }}">
            @endforeach
        </div>
        <div class="absolute inset-0 bg-gradient-to-r from-emerald-950/95 via-emerald-950/75 to-emerald-950/35"></div>
        <div class="relative mx-auto flex min-h-[31rem] max-w-7xl items-center px-5 py-16 lg:min-h-[36rem] lg:px-8 lg:py-24">
            <div class="max-w-2xl">
                <p class="text-xs font-bold uppercase tracking-[0.22em] text-emerald-200">Explore Bali your way</p>
                <h1 class="mt-5 max-w-xl font-serif text-5xl leading-[1.08] tracking-tight sm:text-6xl lg:text-7xl">Bali experiences, made easy to plan.</h1>
                <p class="mt-5 max-w-lg text-base leading-7 text-emerald-100 sm:text-lg">Choose an activity or day trip, or book an airport pickup, drop-off, or hotel transfer through its own booking form.</p>
                <div class="mt-8 flex flex-wrap gap-3">
                    <button type="button" data-open-catalog-search class="inline-flex min-h-12 items-center justify-center gap-2 rounded-full bg-amber-300 px-6 text-sm font-bold text-emerald-950 transition hover:bg-amber-200">
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7" /><path d="m16 16 4 4" /></svg>
                        Search experiences
                    </button>
                    <a href="{{ route('catalog.all') }}" class="inline-flex min-h-12 items-center justify-center rounded-full border border-white/60 px-6 text-sm font-bold text-white transition hover:bg-white/10">Browse all packages</a>
                </div>
                <div class="mt-8 flex flex-wrap gap-x-5 gap-y-3 text-xs font-bold text-emerald-50 sm:text-sm">
                    <span class="inline-flex items-center gap-2"><span class="grid size-6 place-items-center rounded-full border border-emerald-200/60 text-amber-300" aria-hidden="true">&#10003;</span>Free Cancellation</span>
                    <span class="inline-flex items-center gap-2"><span class="grid size-6 place-items-center rounded-full border border-emerald-200/60 text-amber-300" aria-hidden="true">&#10003;</span>Pickup Available</span>
                    <span class="inline-flex items-center gap-2"><span class="grid size-6 place-items-center rounded-full border border-emerald-200/60 text-amber-300" aria-hidden="true">&#10003;</span>Guided Tour</span>
                    <span class="inline-flex items-center gap-2"><span class="grid size-6 place-items-center rounded-full border border-emerald-200/60 text-amber-300" aria-hidden="true">&#10003;</span>Guaranteed affordable and transparent pricing</span>
                </div>
            </div>
        </div>
        @if ($slideImages->count() > 1)
            <button type="button" data-hero-slideshow-toggle class="absolute bottom-4 right-5 hidden rounded-full border border-white/40 bg-emerald-950/70 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-950 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white lg:right-8">Pause slideshow</button>
        @endif
    </section>

    @if ($regions->isNotEmpty())
        <section class="bg-stone-50">
            <div class="mx-auto max-w-7xl px-5 py-14 lg:px-8 lg:py-20">
                <p class="text-xs font-bold uppercase tracking-[0.2em] text-amber-800">Explore by region</p>
                <h2 class="mt-3 font-serif text-3xl tracking-tight text-emerald-950 sm:text-4xl">Where to go in Bali</h2>
                <div class="mt-7 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
                    @foreach ($regions as $region)
                        <a href="{{ route('destinations.index', ['region' => $region->id]) }}" class="group relative aspect-[4/5] overflow-hidden rounded-2xl bg-emerald-900">
                            @if ($region->thumbnail)
                                <img src="{{ \App\Support\MediaUrl::for($region->thumbnail) }}" alt="" class="h-full w-full object-cover transition duration-500 group-hover:scale-105" loading="lazy">
                            @else
                                <div class="h-full bg-gradient-to-br from-emerald-800 via-teal-700 to-amber-500"></div>
                            @endif
                            <div class="absolute inset-0 bg-gradient-to-t from-emerald-950/90 via-emerald-950/10 to-transparent"></div>
                            <div class="absolute inset-x-0 bottom-0 p-4 text-white sm:p-5">
                                <h3 class="font-serif text-xl leading-tight sm:text-2xl lg:text-3xl">{{ $region->name }}</h3>
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    @if ($recommendedDestinations->isNotEmpty())
        <section id="destinasi" class="bg-white">
            <div class="mx-auto max-w-7xl px-5 py-14 lg:px-8 lg:py-20">
                <div class="mb-7 flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-[0.2em] text-amber-800">Where to go</p>
                        <h2 class="mt-3 font-serif text-3xl tracking-tight text-emerald-950 sm:text-4xl">Recommended destinations</h2>
                        <p class="mt-3 text-sm text-slate-600">Find the places that make Bali special.</p>
                    </div>
                    <a href="{{ route('destinations.index') }}" class="text-sm font-bold text-emerald-800 hover:text-emerald-950">Explore all Destinations &rarr;</a>
                </div>
                <div class="grid grid-cols-2 gap-3 lg:grid-cols-4 lg:gap-5">
                    @foreach ($recommendedDestinations as $destination)
                        <a href="{{ route('destinations.show', ['destination' => $destination['slug']]) }}" class="group relative aspect-[4/5] overflow-hidden rounded-2xl bg-emerald-900">
                            @if ($destination['image'])
                                <img src="{{ $destination['image'] }}" alt="{{ $destination['name'] }}" class="h-full w-full object-cover transition duration-500 group-hover:scale-105" loading="lazy">
                            @else
                                <div class="h-full bg-gradient-to-br from-emerald-800 via-teal-700 to-amber-500"></div>
                            @endif
                            <div class="absolute inset-0 bg-gradient-to-t from-emerald-950/90 via-emerald-950/10 to-transparent"></div>
                            <div class="absolute inset-x-0 bottom-0 p-4 text-white sm:p-5">
                                @if ($destination['region'])
                                    <p class="text-xs font-bold uppercase tracking-[0.14em] text-emerald-100">{{ $destination['region'] }}</p>
                                @endif
                                <h3 class="mt-1 line-clamp-3 break-words font-serif text-xl leading-tight sm:text-2xl lg:text-3xl">{{ $destination['name'] }}</h3>
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <section id="produk" class="mx-auto max-w-7xl px-5 py-14 lg:px-8 lg:py-20">
        <div class="mb-7 flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.2em] text-amber-800">Travel catalog</p>
                <h2 class="mt-3 font-serif text-3xl tracking-tight text-emerald-950 sm:text-4xl">Find your next experience</h2>
                <p class="mt-3 text-sm text-slate-600">Find a little adventure, wherever you go.</p>
            </div>
            <a href="{{ route('catalog.all') }}" class="text-sm font-bold text-emerald-800 hover:text-emerald-950">Explore all experiences &rarr;</a>
        </div>
        @if ($products->isEmpty())
            <div class="rounded-2xl border border-dashed border-stone-300 bg-white px-6 py-14 text-center">
                <h3 class="text-lg font-bold">Packages are being prepared</h3>
                <p class="mt-2 text-slate-600">Please check back soon for activities, day trips, and transfers.</p>
            </div>
        @else
            <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($products as $product)
                    <x-home-product-card :product="$product" :usd-idr-rate="$usdIdrRate" :catalog-tags="$catalogTags" />
                @endforeach
            </div>
        @endif
    </section>

    @if ($catalogTags->isNotEmpty())
        <section id="tagged-experiences" class="scroll-mt-24 bg-white">
            <div class="mx-auto max-w-7xl px-5 py-14 lg:px-8 lg:py-20">
                <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-[0.2em] text-amber-800">Explore by tag</p>
                        <h2 class="mt-3 font-serif text-3xl tracking-tight text-emerald-950 sm:text-4xl">Find your kind of adventure</h2>
                        <p class="mt-3 text-sm text-slate-600">Choose a tag to discover more experiences.</p>
                    </div>
                    <a href="{{ route('catalog.all') }}" class="text-sm font-bold text-emerald-800 hover:text-emerald-950">Explore all experiences &rarr;</a>
                </div>
                <div data-scroll-group class="flex items-start gap-3">
                    <nav data-scroll-track aria-label="Filter experiences by tag" class="flex min-w-0 flex-1 gap-2 overflow-x-auto pb-3">
                        <a href="{{ route('catalog.index') }}#tagged-experiences" @if ($selectedTag === '') aria-current="true" @endif class="shrink-0 rounded-full border px-4 py-2 text-sm font-bold transition {{ $selectedTag === '' ? 'border-emerald-900 bg-emerald-900 text-white' : 'border-stone-300 text-emerald-900 hover:bg-emerald-50' }}">All tagged</a>
                        @foreach ($catalogTags as $tag)
                            <a href="{{ route('catalog.index', ['tag' => $tag->slug]) }}#tagged-experiences" @if ($selectedTag === $tag->slug) aria-current="true" @endif class="shrink-0 rounded-full border px-4 py-2 text-sm font-bold transition {{ $selectedTag === $tag->slug ? 'border-emerald-900 bg-emerald-900 text-white' : 'border-stone-300 text-emerald-900 hover:bg-emerald-50' }}">{{ $tag->name }}</a>
                        @endforeach
                    </nav>
                    <div data-scroll-controls hidden class="flex shrink-0 gap-2">
                        <button type="button" data-scroll-previous aria-label="Previous tags" class="grid size-10 place-items-center rounded-full border border-stone-300 font-bold text-emerald-900 disabled:opacity-40">&larr;</button>
                        <button type="button" data-scroll-next aria-label="Next tags" class="grid size-10 place-items-center rounded-full border border-stone-300 font-bold text-emerald-900 disabled:opacity-40">&rarr;</button>
                    </div>
                </div>
                @if ($taggedProducts->isNotEmpty())
                    <div data-scroll-group class="mt-4">
                        <div class="mb-3 flex items-center justify-between gap-3">
                            <p class="text-sm text-slate-500">Scroll to explore {{ $taggedProducts->count() }} {{ $taggedProducts->count() === 1 ? 'experience' : 'experiences' }}</p>
                            <div data-scroll-controls hidden class="flex gap-2">
                                <button type="button" data-scroll-previous aria-label="Previous experiences" class="grid size-10 place-items-center rounded-full border border-stone-300 font-bold text-emerald-900 disabled:opacity-40">&larr;</button>
                                <button type="button" data-scroll-next aria-label="Next experiences" class="grid size-10 place-items-center rounded-full border border-stone-300 font-bold text-emerald-900 disabled:opacity-40">&rarr;</button>
                            </div>
                        </div>
                        <div data-scroll-track tabindex="0" role="region" aria-label="Tagged experiences" class="flex snap-x snap-mandatory gap-4 overflow-x-auto pb-4 focus-visible:outline-2 focus-visible:outline-emerald-700">
                            @foreach ($taggedProducts as $product)
                                <x-home-product-card :product="$product" :usd-idr-rate="$usdIdrRate" :catalog-tags="$catalogTags" :selected-tag="$selectedTag" class="w-[85%] shrink-0 snap-start sm:w-[45%] lg:w-[31.5%]" />
                            @endforeach
                        </div>
                    </div>
                @else
                    <p class="mt-5 rounded-2xl border border-dashed border-stone-300 bg-stone-50 p-6 text-sm text-slate-600">No experiences match this tag yet. Try another tag.</p>
                @endif
            </div>
        </section>
    @endif

    <section id="cara-pesan" class="bg-emerald-950 text-white">
        <div class="mx-auto grid max-w-7xl gap-8 px-5 py-14 md:grid-cols-2 lg:grid-cols-4 lg:px-8 lg:py-20">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.2em] text-amber-300">How to book</p>
                <h2 class="mt-3 font-serif text-3xl tracking-tight sm:text-4xl">Simple from start to finish.</h2>
                <p class="mt-3 text-sm leading-6 text-emerald-100">Our team will help coordinate your Bali experience.</p>
            </div>
            <div class="flex gap-4 lg:block"><span class="grid size-10 shrink-0 place-items-center rounded-full border border-emerald-400 text-sm font-bold text-amber-300">01</span><div><h3 class="font-bold lg:mt-4">Choose a product</h3><p class="mt-2 text-sm leading-6 text-emerald-100">Choose an activity, day trip, or transfer.</p></div></div>
            <div class="flex gap-4 lg:block"><span class="grid size-10 shrink-0 place-items-center rounded-full border border-emerald-400 text-sm font-bold text-amber-300">02</span><div><h3 class="font-bold lg:mt-4">Enter your trip details</h3><p class="mt-2 text-sm leading-6 text-emerald-100">Select your date and share your travel details.</p></div></div>
            <div class="flex gap-4 lg:block"><span class="grid size-10 shrink-0 place-items-center rounded-full border border-emerald-400 text-sm font-bold text-amber-300">03</span><div><h3 class="font-bold lg:mt-4">Arrange payment</h3><p class="mt-2 text-sm leading-6 text-emerald-100">Choose a deposit or pay later for activities and day trips. Transfers are confirmed separately.</p></div></div>
        </div>
    </section>

    @if ($guideArticles->isNotEmpty())
        <section id="bali-now" class="bg-white">
            <div class="mx-auto max-w-7xl px-5 py-14 lg:px-8 lg:py-20">
                <div class="mb-7 flex flex-wrap items-end justify-between gap-4">
                    <div><p class="text-xs font-bold uppercase tracking-[0.2em] text-amber-800">Tour Guide &amp; Local Tips</p><h2 class="mt-3 font-serif text-3xl tracking-tight text-emerald-950 sm:text-4xl">Bali Now</h2><p class="mt-3 text-sm text-slate-600">Travel ideas, local guides, and practical tips for planning your Bali trip.</p></div>
                    <a href="{{ route('bali-now.index') }}" class="text-sm font-bold text-emerald-800 hover:text-emerald-950">View all articles &rarr;</a>
                </div>
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($guideArticles as $article)
                        <a href="{{ route('bali-now.show', ['article' => $article->slug]) }}" class="group grid overflow-hidden rounded-2xl bg-stone-100 {{ $loop->first ? 'sm:col-span-2 lg:col-span-1' : 'grid-cols-[7.5rem_1fr] sm:block' }}">
                            <div class="{{ $loop->first ? 'aspect-[16/10]' : 'min-h-36 sm:aspect-[16/10]' }} overflow-hidden bg-emerald-900">
                                @if ($article->thumbnail)
                                    <img src="{{ \App\Support\MediaUrl::for($article->thumbnail) }}" alt="{{ $article->title }}" class="h-full w-full object-cover transition duration-500 group-hover:scale-105" loading="lazy">
                                @else
                                    <div class="grid h-full place-items-center bg-gradient-to-br from-emerald-900 via-teal-700 to-amber-500 text-3xl font-bold text-white">Bali</div>
                                @endif
                            </div>
                            <div class="p-4 sm:p-5">
                                @if ($article->published_at)
                                    <p class="text-xs font-bold uppercase tracking-[0.12em] text-amber-800">{{ $article->published_at->format('M j, Y') }}</p>
                                @endif
                                <h3 class="mt-2 font-serif text-xl leading-snug text-emerald-950 group-hover:text-emerald-700">{{ $article->title }}</h3>
                                @if ($article->excerpt)
                                    <p class="mt-2 line-clamp-2 text-sm leading-6 text-slate-600 {{ $loop->first ? '' : 'hidden sm:block' }}">{{ $article->excerpt }}</p>
                                @endif
                                <span class="mt-3 inline-block text-sm font-bold text-emerald-800">Read article &rarr;</span>
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <dialog data-catalog-search-dialog class="m-auto w-[calc(100%_-_2rem)] max-w-2xl rounded-3xl bg-white p-0 text-slate-900 shadow-2xl backdrop:bg-slate-950/70">
        <div class="p-6 sm:p-8">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <p class="text-sm font-bold uppercase tracking-[0.2em] text-emerald-800">Find your experience</p>
                    <h2 class="mt-2 text-2xl font-black sm:text-3xl">Where and when will you explore?</h2>
                </div>
                <button type="button" data-close-catalog-search aria-label="Close search" class="grid size-10 shrink-0 place-items-center rounded-full bg-stone-100 text-slate-600 transition hover:bg-stone-200 hover:text-slate-900">
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18" /></svg>
                </button>
            </div>
            <form action="{{ route('catalog.all') }}" method="GET" class="mt-7 grid gap-4 sm:grid-cols-[1fr_0.75fr_auto] sm:items-end">
                <div>
                    <label for="catalog-search-query" class="mb-1.5 block text-sm font-bold">Place or activity</label>
                    <input id="catalog-search-query" name="q" type="search" list="catalog-search-suggestions" maxlength="100" autocomplete="off" placeholder="Try Ubud, Nusa Penida, or rafting" class="w-full rounded-xl border border-stone-300 bg-white px-4 py-3 outline-none transition focus:border-emerald-700 focus:ring-2 focus:ring-emerald-100">
                    <datalist id="catalog-search-suggestions">
                        @foreach ($searchSuggestions as $suggestion)
                            <option value="{{ $suggestion }}"></option>
                        @endforeach
                    </datalist>
                    <p class="mt-1.5 text-xs text-slate-500">Popular recommendations are suggested as you type.</p>
                </div>
                <div>
                    <label for="catalog-search-date" class="mb-1.5 block text-sm font-bold">Travel date</label>
                    <input id="catalog-search-date" name="date" type="date" min="{{ now()->toDateString() }}" class="w-full rounded-xl border border-stone-300 bg-white px-4 py-3 outline-none transition focus:border-emerald-700 focus:ring-2 focus:ring-emerald-100">
                </div>
                <button type="submit" aria-label="Search catalog" class="inline-flex h-12 items-center justify-center gap-2 rounded-xl bg-emerald-900 px-5 font-bold text-white transition hover:bg-emerald-800 sm:w-12 sm:px-0">
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7" /><path d="m16 16 4 4" /></svg>
                    <span class="sm:sr-only">Search</span>
                </button>
            </form>
        </div>
    </dialog>
@endsection
