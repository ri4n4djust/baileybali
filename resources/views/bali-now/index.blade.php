@extends('layouts.storefront')

@section('title', 'Bali Now | Tour Guides & Travel Tips | '.config('app.name'))
@section('meta_description', 'Explore Bali travel guides, local tips, and practical advice to help plan your next trip.')

@section('content')
    <section class="bg-emerald-950 text-white">
        <div class="mx-auto max-w-7xl px-5 py-14 lg:px-8 lg:py-18">
            <p class="text-sm font-bold uppercase tracking-[0.22em] text-emerald-300">Tour Guide &amp; Local Tips</p>
            <h1 class="mt-3 max-w-3xl text-4xl font-black tracking-tight sm:text-5xl">Bali Now</h1>
            <p class="mt-4 max-w-2xl text-lg leading-8 text-emerald-100">Travel guides, local insights, and practical tips to help you make the most of your time in Bali.</p>
        </div>
    </section>

    <section class="mx-auto max-w-7xl px-5 py-14 lg:px-8 lg:py-18">
        @if ($articles->isNotEmpty())
            <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($articles as $article)
                    <a href="{{ route('bali-now.show', ['article' => $article->slug]) }}" class="group overflow-hidden rounded-3xl border border-stone-200 bg-white shadow-sm transition hover:-translate-y-1 hover:shadow-xl">
                        @if ($article->thumbnail)
                            <img src="{{ \App\Support\MediaUrl::for($article->thumbnail) }}" alt="{{ $article->title }}" class="h-56 w-full object-cover" loading="lazy">
                        @else
                            <div class="grid h-56 place-items-center bg-gradient-to-br from-emerald-900 via-teal-700 to-amber-400 text-white" aria-hidden="true">
                                <span class="text-5xl font-black tracking-tight">Bali</span>
                            </div>
                        @endif
                        <div class="p-5">
                            @if ($article->published_at)
                                <p class="text-xs font-bold uppercase tracking-[0.16em] text-emerald-800">{{ $article->published_at->format('M j, Y') }}</p>
                            @endif
                            <h2 class="mt-2 text-xl font-black text-slate-900 transition group-hover:text-emerald-800">{{ $article->title }}</h2>
                            @if ($article->excerpt)
                                <p class="mt-2 line-clamp-3 text-sm leading-6 text-slate-600">{{ $article->excerpt }}</p>
                            @endif
                            <span class="mt-4 inline-flex items-center gap-2 text-sm font-bold text-emerald-800">
                                Read article
                                <span class="transition group-hover:translate-x-1" aria-hidden="true">&rarr;</span>
                            </span>
                        </div>
                    </a>
                @endforeach
            </div>

            <div class="mt-8">
                {{ $articles->links() }}
            </div>
        @else
            <div class="rounded-3xl border border-stone-200 bg-white px-6 py-14 text-center">
                <h2 class="text-2xl font-black text-slate-900">New Bali guides are on the way</h2>
                <p class="mt-3 text-slate-600">Check back soon for local tips and travel inspiration.</p>
            </div>
        @endif
    </section>
@endsection
