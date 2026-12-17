@extends('layouts.storefront')

@section('seo_tags')
    @seo($article)
@endsection

@section('content')
    <article>
        <header class="bg-emerald-950 text-white">
            <div class="mx-auto max-w-4xl px-5 py-14 lg:px-8 lg:py-18">
                <a href="{{ route('bali-now.index') }}" class="text-sm font-bold text-emerald-200 transition hover:text-white">&larr; Back to Bali Now</a>
                <p class="mt-6 text-sm font-bold uppercase tracking-[0.22em] text-emerald-300">Tour Guide &amp; Local Tips</p>
                <h1 class="mt-3 text-4xl font-black tracking-tight sm:text-5xl">{{ $article->title }}</h1>
                @if ($article->published_at)
                    <p class="mt-4 text-sm text-emerald-100">{{ $article->published_at->format('F j, Y') }}</p>
                @endif
                @if ($article->excerpt)
                    <p class="mt-5 text-lg leading-8 text-emerald-100">{{ $article->excerpt }}</p>
                @endif
            </div>
        </header>

        @if (count($article->gallery ?? []) > 1)
            <section aria-label="Article gallery" class="mx-auto mt-10 max-w-5xl px-5 lg:px-8">
                <h2 class="text-xl font-bold text-slate-900">Gallery</h2>
                <div data-itinerary-gallery class="mt-4">
                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                    @foreach ($article->gallery as $image)
                            <a href="{{ \App\Support\MediaUrl::for($image) }}" data-itinerary-photo aria-label="View gallery photo {{ $loop->iteration }} of {{ $article->title }}" @if ($loop->iteration > 5) hidden @endif class="group relative block aspect-[4/3] overflow-hidden rounded-xl bg-stone-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700">
                                <img src="{{ \App\Support\MediaUrl::for($image) }}" alt="{{ $article->title }} - gallery photo {{ $loop->iteration }}" loading="lazy" class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-105">
                            </a>
                    @endforeach
                        @if (count($article->gallery) > 5)
                            <button type="button" data-itinerary-gallery-more aria-label="Show {{ count($article->gallery) - 5 }} more photos" class="flex aspect-[4/3] flex-col items-center justify-center gap-1 rounded-xl border border-dashed border-emerald-300 bg-emerald-50 text-emerald-900 transition hover:bg-emerald-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700">
                                <span aria-hidden="true" class="text-4xl font-light leading-none">+{{ count($article->gallery) - 5 }}</span>
                                <span class="text-sm font-semibold">Show more</span>
                            </button>
                        @endif
                    </div>
                </div>
            </section>

            <dialog data-itinerary-lightbox aria-label="Article photo" class="m-auto max-h-[90vh] w-[min(90vw,60rem)] rounded-2xl bg-white p-4 shadow-2xl backdrop:bg-black/70">
                <div class="flex items-center justify-between gap-4">
                    <p data-itinerary-lightbox-caption class="font-bold text-slate-900"></p>
                    <button type="button" data-itinerary-lightbox-close aria-label="Close photo" class="rounded-lg px-3 py-2 text-xl font-bold hover:bg-stone-100">&times;</button>
                </div>
                <img data-itinerary-lightbox-image alt="" class="mx-auto max-h-[70vh] max-w-full object-contain">
                <div data-itinerary-lightbox-navigation>
                    <div class="mt-3 flex justify-center gap-3">
                        <button type="button" data-itinerary-lightbox-previous class="rounded-lg border border-stone-300 px-4 py-2 font-semibold hover:bg-stone-100">Previous</button>
                        <button type="button" data-itinerary-lightbox-next class="rounded-lg border border-stone-300 px-4 py-2 font-semibold hover:bg-stone-100">Next</button>
                    </div>
                </div>
            </dialog>
        @endif

        <div class="mx-auto max-w-4xl px-5 py-12 lg:px-8 lg:py-16">
            <div class="rich-text text-slate-700">{!! $bodyHtml !!}</div>
            <a href="{{ route('bali-now.index') }}" class="mt-10 inline-flex items-center gap-2 font-bold text-emerald-800 transition hover:text-emerald-950">
                <span aria-hidden="true">&larr;</span>
                More Bali guides
            </a>
        </div>
    </article>
@endsection
