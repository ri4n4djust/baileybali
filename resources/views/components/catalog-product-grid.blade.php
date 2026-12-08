@props([
    'products',
    'usdIdrRate',
    'selectedDate' => '',
    'selectedTag' => '',
    'catalogTags' => collect(),
    'emptyTitle' => 'No matching experiences found',
    'emptyMessage' => 'Try another destination, activity, or date.',
])

@if ($products->isEmpty())
    <div class="rounded-3xl border border-dashed border-stone-300 bg-white px-6 py-16 text-center">
        <p class="text-lg font-bold text-slate-800">{{ $emptyTitle }}</p>
        <p class="mt-2 text-slate-500">{{ $emptyMessage }}</p>
    </div>
@else
    <div data-catalog-grid class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5">
        @foreach ($products as $product)
            <article
                data-catalog-item
                data-catalog-index="{{ $loop->iteration }}"
                @if ($loop->iteration > 12) hidden @endif
                class="group overflow-hidden rounded-2xl border border-stone-200 bg-white shadow-sm transition hover:-translate-y-1 hover:shadow-xl"
            >
                <a href="{{ $product['type'] === 'transfer'
                    ? route('transfers.index', array_filter(['date' => $selectedDate]))
                    : route('products.show', [
                        'type' => $product['type'],
                        'slug' => $product['slug'],
                    ] + array_filter(['date' => $selectedDate]))
                }}" class="block">
                    @if ($product['image'])
                        <img src="{{ $product['image'] }}" alt="{{ $product['title'] }}" class="h-56 w-full object-cover transition duration-500 group-hover:scale-[1.02]" loading="lazy">
                    @else
                        <div class="flex h-56 items-end bg-gradient-to-br from-emerald-800 via-teal-700 to-amber-500 p-6">
                            <span class="text-4xl font-black text-white/90">{{ $product['type_label'] }}</span>
                        </div>
                    @endif
                    <div class="p-4">
                        <div class="flex items-center justify-between gap-3">
                            <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-bold uppercase tracking-wide text-emerald-800">{{ $product['type_label'] }}</span>
                            @php
                                $visibleCatalogTag = collect($catalogTags)
                                    ->filter(fn (mixed $catalogTag): bool => $selectedTag === ''
                                        || (string) $catalogTag->slug === $selectedTag)
                                    ->first(fn (mixed $catalogTag): bool => in_array(
                                        (string) $catalogTag->slug,
                                        $product['catalog_tags'] ?? [],
                                        true,
                                    ));
                            @endphp
                            @if ($visibleCatalogTag)
                                <span class="text-xs font-bold text-rose-700">{{ $visibleCatalogTag->name }}</span>
                            @elseif ($catalogTags->isEmpty() && $product['has_discount'])
                                <span class="text-xs font-bold text-rose-700">Special offer</span>
                            @endif
                        </div>
                        <h3 class="mt-2 text-lg font-black leading-snug text-slate-900">{{ $product['title'] }}</h3>
                        <x-rating :rating="$product['rating']" :count="$product['review_count']" class="mt-1" />
                        @if ($product['subtitle'])
                            <p class="mt-1 text-sm text-slate-500">{{ $product['subtitle'] }}</p>
                        @endif
                        @if ($product['description'])
                            <p class="mt-2 line-clamp-2 text-sm leading-5 text-slate-600">{{ $product['description'] }}</p>
                        @endif
                        <div class="mt-3 flex items-end justify-between border-t border-stone-100 pt-3">
                            <div>
                                @if ($product['type'] === 'transfer')
                                    <p class="text-lg font-black text-emerald-900">Route-based pricing</p>
                                    <span class="text-xs font-medium text-slate-500">Choose your route to see fares</span>
                                @else
                                    @if ($product['type'] === 'tour-activity' && $product['has_discount'])
                                        <x-price :amount="$product['regular_price']" :rate="$usdIdrRate" class="text-sm text-slate-400 line-through" />
                                    @endif
                                    <p class="text-lg font-black text-emerald-900"><x-price :amount="$product['price']" :rate="$usdIdrRate" /> <span class="text-xs font-medium text-slate-500">{{ $product['unit_label'] }}</span></p>
                                @endif
                            </div>
                            <span class="font-bold text-emerald-800 transition group-hover:translate-x-1">View details &rarr;</span>
                        </div>
                    </div>
                </a>
            </article>
        @endforeach
    </div>
    @if ($products->count() > 12)
        <div class="mt-8 flex justify-center">
            <button
                type="button"
                data-catalog-load-more
                class="inline-flex min-w-36 items-center justify-center rounded-full border border-emerald-700 bg-white px-6 py-3 font-bold text-emerald-800 shadow-sm transition hover:bg-emerald-50"
            >
                Load More
            </button>
        </div>
    @endif
@endif