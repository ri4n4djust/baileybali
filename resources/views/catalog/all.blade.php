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
                @if ($selectedTag)
                    <input type="hidden" name="tag" value="{{ $selectedTag }}">
                @endif
                @if ($selectedRegion)
                    <input type="hidden" name="region" value="{{ $selectedRegion }}">
                @endif
                @if ($selectedType)
                    <input type="hidden" name="type" value="{{ $selectedType }}">
                @endif
                @if ($selectedCategory)
                    <input type="hidden" name="category" value="{{ $selectedCategory }}">
                @endif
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

            <div class="mt-5 flex flex-col gap-4">
                <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                    <span class="shrink-0 text-xs font-bold uppercase tracking-[0.16em] text-emerald-200">Product type</span>
                    <div class="flex gap-2 overflow-x-auto pb-1 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
                        @foreach ([
                            '' => 'All',
                            'tour-activity' => 'Tour Activity',
                            'daytrip' => 'Day Trip',
                        ] as $type => $label)
                            <a
                                href="{{ route('catalog.all', array_filter(['q' => $query ?: null, 'date' => $selectedDate ?: null, 'tag' => $selectedTag ?: null, 'region' => $selectedRegion ?: null, 'type' => $type ?: null, 'category' => $selectedCategory ?: null])) }}"
                                class="inline-flex shrink-0 rounded-full px-4 py-2 text-sm font-bold transition {{ $selectedType === $type ? 'bg-white text-emerald-950' : 'border border-white/20 bg-white/10 text-white hover:bg-white/20' }}"
                            >
                                {{ $label }}
                            </a>
                        @endforeach
                    </div>
                </div>

                @if ($catalogCategories->isNotEmpty())
                    <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                        <span class="shrink-0 text-xs font-bold uppercase tracking-[0.16em] text-emerald-200">Category</span>
                        <div class="flex gap-2 overflow-x-auto pb-1 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
                            <a href="{{ route('catalog.all', array_filter(['q' => $query ?: null, 'date' => $selectedDate ?: null, 'tag' => $selectedTag ?: null, 'region' => $selectedRegion ?: null, 'type' => $selectedType ?: null])) }}"
                                class="inline-flex shrink-0 rounded-full px-4 py-2 text-sm font-bold transition {{ $selectedCategory === '' ? 'bg-white text-emerald-950' : 'border border-white/20 bg-white/10 text-white hover:bg-white/20' }}">All categories</a>
                            @foreach ($catalogCategories as $category)
                                <a href="{{ route('catalog.all', array_filter(['q' => $query ?: null, 'date' => $selectedDate ?: null, 'tag' => $selectedTag ?: null, 'region' => $selectedRegion ?: null, 'type' => $selectedType ?: null, 'category' => $category->slug])) }}"
                                    class="inline-flex shrink-0 rounded-full px-4 py-2 text-sm font-bold transition {{ $selectedCategory === $category->slug ? 'bg-white text-emerald-950' : 'border border-white/20 bg-white/10 text-white hover:bg-white/20' }}">{{ $category->name }}</a>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                    <div class="flex items-center gap-2">
                        <span class="shrink-0 text-xs font-bold uppercase tracking-[0.16em] text-emerald-200">Tag</span>
                        <div class="flex gap-2 overflow-x-auto pb-1 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
                    @foreach ($catalogTags as $tag)
                        <a
                            href="{{ route('catalog.all', array_filter(['q' => $query ?: null, 'date' => $selectedDate ?: null, 'tag' => $tag->slug, 'region' => $selectedRegion ?: null, 'type' => $selectedType ?: null, 'category' => $selectedCategory ?: null])) }}"
                            class="inline-flex shrink-0 rounded-full px-4 py-2 text-sm font-bold transition {{ $selectedTag === $tag->slug ? 'bg-amber-300 text-emerald-950' : 'border border-white/20 bg-white/10 text-white hover:bg-white/20' }}"
                        >
                            {{ $tag->name }}
                        </a>
                    @endforeach
                        </div>
                    </div>

                    @if ($regions->isNotEmpty())
                        <form action="{{ route('catalog.all') }}" method="GET" class="flex shrink-0 items-center gap-2">
                            @if ($query)
                                <input type="hidden" name="q" value="{{ $query }}">
                            @endif
                            @if ($selectedDate)
                                <input type="hidden" name="date" value="{{ $selectedDate }}">
                            @endif
                            @if ($selectedTag)
                                <input type="hidden" name="tag" value="{{ $selectedTag }}">
                            @endif
                            @if ($selectedType)
                                <input type="hidden" name="type" value="{{ $selectedType }}">
                            @endif
                            @if ($selectedCategory)
                                <input type="hidden" name="category" value="{{ $selectedCategory }}">
                            @endif
                            <label for="catalog-region" class="text-sm font-bold text-emerald-100">Area / Region</label>
                            <select
                                id="catalog-region"
                                name="region"
                                onchange="this.form.submit()"
                                class="rounded-full border border-white/20 bg-emerald-900 px-4 py-2 text-sm font-bold text-white outline-none transition focus:border-amber-300"
                            >
                                <option value="">All areas</option>
                                @foreach ($regions as $region)
                                    <option value="{{ $region }}" @selected($selectedRegion === $region)>{{ $region }}</option>
                                @endforeach
                            </select>
                        </form>
                    @endif
                </div>
            </div>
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
                    @elseif ($selectedTag)
                        {{ $catalogTags->firstWhere('slug', $selectedTag)?->name ?? 'Filtered experiences' }}
                    @elseif ($selectedRegion)
                        Experiences in {{ $selectedRegion }}
                    @elseif ($selectedCategory)
                        {{ $catalogCategories->firstWhere('slug', $selectedCategory)?->name ?? 'Filtered experiences' }}
                    @elseif ($selectedType === 'tour-activity')
                        Tour Activities
                    @elseif ($selectedType === 'daytrip')
                        Day Trips
                    @else
                        Explore every package
                    @endif
                </h2>
            </div>
            @if ($query !== '' || $selectedDate !== '' || $selectedTag !== '' || $selectedRegion !== '' || $selectedType !== '' || $selectedCategory !== '')
                <a href="{{ route('catalog.all') }}" class="font-bold text-emerald-800 transition hover:text-emerald-950">Clear filters</a>
            @endif
        </div>

        <x-catalog-product-grid
            :products="$products"
            :usd-idr-rate="$usdIdrRate"
            :selected-date="$selectedDate"
            :selected-tag="$selectedTag"
            :catalog-tags="$catalogTags"
        />
    </section>
@endsection
