@props(['product', 'usdIdrRate', 'catalogTags' => collect(), 'selectedTag' => ''])

@php
    $visibleTag = $catalogTags->first(fn ($tag) => ($selectedTag === '' || $tag->slug === $selectedTag)
        && in_array($tag->slug, $product['catalog_tags'], true));
@endphp

<article {{ $attributes->merge(['class' => 'group h-full overflow-hidden rounded-2xl border border-stone-200 bg-white shadow-sm transition hover:-translate-y-1 hover:shadow-lg']) }}>
    <a href="{{ route('products.show', ['type' => $product['type'], 'slug' => $product['slug']]) }}" class="flex h-full flex-col">
        <div class="relative aspect-[16/10] overflow-hidden bg-emerald-900">
            @if ($product['image'])
                <img src="{{ $product['image'] }}" alt="{{ $product['title'] }}" class="h-full w-full object-cover transition duration-500 group-hover:scale-105" loading="lazy">
            @else
                <div class="flex h-full items-end bg-gradient-to-br from-emerald-900 via-teal-700 to-amber-500 p-5 text-2xl font-black text-white">{{ $product['type_label'] }}</div>
            @endif
            <span class="absolute left-4 top-4 rounded-full bg-white px-3 py-1.5 text-xs font-bold text-emerald-950">{{ $product['type_label'] }}</span>
            @if ($visibleTag)
                <span class="absolute right-4 top-4 rounded-full bg-amber-200 px-3 py-1.5 text-xs font-bold text-emerald-950">{{ $visibleTag->name }}</span>
            @endif
        </div>
        <div class="flex flex-1 flex-col p-5">
            <div class="flex flex-wrap items-center justify-between gap-2">
                @if ($product['subtitle'])
                    <p class="text-xs font-bold uppercase tracking-wide text-slate-500">{{ $product['subtitle'] }}</p>
                @endif
                <x-rating :rating="$product['rating']" :count="$product['review_count']" />
            </div>
            <h3 class="mt-3 line-clamp-2 break-words text-lg font-bold leading-snug text-emerald-950 transition group-hover:text-emerald-700">{{ $product['title'] }}</h3>
            @if ($product['description'])
                <p class="mt-2 line-clamp-2 text-sm leading-6 text-slate-600">{{ $product['description'] }}</p>
            @endif
            <div class="mt-auto flex items-end justify-between gap-3 border-t border-stone-100 pt-4">
                <div class="pt-4">
                    <span class="block text-xs text-slate-500">From</span>
                    @if ($product['type'] === 'tour-activity' && $product['has_discount'])
                        <x-price :amount="$product['regular_price']" :rate="$usdIdrRate" class="text-sm text-slate-400 line-through" />
                    @endif
                    <span class="text-lg font-black text-emerald-900"><x-price :amount="$product['price']" :rate="$usdIdrRate" /></span>
                    <span class="text-xs text-slate-500">{{ $product['unit_label'] }}</span>
                </div>
                <span class="shrink-0 text-sm font-bold text-emerald-800">View details &rarr;</span>
            </div>
        </div>
    </a>
</article>
