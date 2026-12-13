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

        @if ($article->thumbnail)
            <div class="mx-auto -mt-2 max-w-5xl px-5 lg:px-8">
                <img src="{{ \App\Support\MediaUrl::for($article->thumbnail) }}" alt="{{ $article->title }}" class="max-h-[34rem] w-full rounded-3xl object-cover shadow-xl">
            </div>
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
