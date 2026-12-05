@props([
    'products',
    'usdIdrRate',
    'selectedDate' => '',
    'emptyTitle' => 'No matching experiences found',
    'emptyMessage' => 'Try another destination, activity, or date.',
])

@if ($products->isEmpty())
    <div class="rounded-3xl border border-dashed border-stone-300 bg-white px-6 py-16 text-center">
        <p class="text-lg font-bold text-slate-800">{{ $emptyTitle }}</p>
        <p class="mt-2 text-slate-500">{{ $emptyMessage }}</p>
    </div>
@else
    <div class="grid gap-6 sm:grid-cols-2 xl:grid-cols-3">
        @foreach ($products as $product)
            <article class="group overflow-hidden rounded-3xl border border-stone-200 bg-white shadow-sm transition hover:-translate-y-1 hover:shadow-xl">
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
                    <div class="p-6">
                        <div class="flex items-center justify-between gap-3">
                            <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-bold uppercase tracking-wide text-emerald-800">{{ $product['type_label'] }}</span>
                            @if ($product['has_discount'])
                                <span class="text-xs font-bold text-rose-700">Special offer</span>
                            @endif
                        </div>
                        <h3 class="mt-4 text-xl font-black leading-snug text-slate-900">{{ $product['title'] }}</h3>
                        <x-rating :rating="$product['rating']" :count="$product['review_count']" class="mt-2" />
                        @if ($product['subtitle'])
                            <p class="mt-2 text-sm text-slate-500">{{ $product['subtitle'] }}</p>
                        @endif
                        @if ($product['description'])
                            <p class="mt-4 line-clamp-2 text-sm leading-6 text-slate-600">{{ $product['description'] }}</p>
                        @endif
                        <div class="mt-6 flex items-end justify-between border-t border-stone-100 pt-5">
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
@endif