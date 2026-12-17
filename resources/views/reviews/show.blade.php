@extends('layouts.storefront')

@section('title', 'Share your review | '.config('app.name'))

@section('content')
    <main class="mx-auto min-h-[70vh] max-w-2xl px-5 py-12 lg:px-8">
        @if (session('review_submitted') || $reviewRequest?->isSubmitted())
            <section class="rounded-3xl border border-emerald-100 bg-white p-8 text-center shadow-lg sm:p-10">
                <div class="mx-auto grid size-16 place-items-center rounded-full bg-emerald-100 text-3xl text-emerald-800" aria-hidden="true">✓</div>
                <h1 class="mt-5 text-3xl font-black tracking-tight text-slate-900">Thank you for your review</h1>
                <p class="mt-3 text-slate-600">Your feedback has been submitted and helps us improve your Bali experience.</p>
                <a href="{{ route('catalog.index') }}" class="mt-6 inline-flex rounded-xl bg-emerald-800 px-5 py-3 font-bold text-white transition hover:bg-emerald-900">Return to homepage</a>
                @if (! $reviewRequest)
                    <a href="{{ route('general-reviews.create') }}" class="mt-4 block font-semibold text-emerald-800 hover:text-emerald-950">Leave another review</a>
                @endif
            </section>
        @else
            <section class="rounded-3xl border border-stone-200 bg-white p-6 shadow-lg sm:p-8">
                <p class="text-sm font-bold uppercase tracking-[0.18em] text-emerald-800">Customer review</p>
                <h1 class="mt-2 text-3xl font-black tracking-tight text-slate-900">How was your experience?</h1>

                @if ($order)
                    <div class="mt-5 rounded-2xl bg-stone-50 p-4">
                        <p class="text-sm text-slate-500">Booking</p>
                        <p class="mt-1 font-bold text-slate-900">{{ $order->order_number }} - {{ $order->product_name }}</p>
                        @if ($order->service_date)
                            <p class="mt-1 text-sm text-slate-600">Service date: {{ $order->service_date->format('d M Y') }}</p>
                        @endif
                    </div>
                @endif

                @if ($errors->has('review'))
                    <div class="mt-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-700">
                        {{ $errors->first('review') }}
                    </div>
                @endif

                <form method="POST" action="{{ $reviewRequest ? route('reviews.submit', ['reviewRequest' => $reviewRequest->token]) : route('general-reviews.store') }}" class="mt-6">
                    @csrf

                    @if (! $reviewRequest)
                        <div class="mb-6">
                            <label for="name" class="font-bold text-slate-900">Your name</label>
                            <input id="name" name="name" type="text" value="{{ old('name') }}" maxlength="255" required autocomplete="name" class="mt-2 w-full rounded-xl border border-stone-300 px-4 py-3 outline-none transition focus:border-emerald-700 focus:ring-2 focus:ring-emerald-100">
                            @error('name')
                                <p class="mt-2 text-sm text-rose-700">{{ $message }}</p>
                            @enderror
                        </div>
                    @endif

                    <fieldset>
                        <legend class="font-bold text-slate-900">Rating</legend>
                        <div class="mt-3 flex gap-2" role="radiogroup" aria-label="Choose a rating">
                            @for ($rating = 1; $rating <= 5; $rating++)
                                <label class="cursor-pointer">
                                    <input
                                        type="radio"
                                        name="rating"
                                        value="{{ $rating }}"
                                        class="peer sr-only"
                                        @checked(old('rating') == $rating)
                                        required
                                    >
                                    <span class="grid size-11 place-items-center rounded-xl border border-stone-300 bg-white text-2xl text-stone-300 transition peer-checked:border-amber-400 peer-checked:bg-amber-100 peer-checked:text-amber-500 peer-focus:ring-2 peer-focus:ring-emerald-200" aria-label="{{ $rating }} star{{ $rating === 1 ? '' : 's' }}">★</span>
                                </label>
                            @endfor
                        </div>
                        @error('rating')
                            <p class="mt-2 text-sm text-rose-700">{{ $message }}</p>
                        @enderror
                    </fieldset>

                    <div class="mt-6">
                        <label for="comment" class="font-bold text-slate-900">Comment <span class="font-normal text-slate-500">(optional)</span></label>
                        <textarea
                            id="comment"
                            name="comment"
                            rows="5"
                            maxlength="2000"
                            class="mt-2 w-full rounded-xl border border-stone-300 px-4 py-3 outline-none transition focus:border-emerald-700 focus:ring-2 focus:ring-emerald-100"
                            placeholder="Tell us about your experience"
                        >{{ old('comment') }}</textarea>
                        @error('comment')
                            <p class="mt-2 text-sm text-rose-700">{{ $message }}</p>
                        @enderror
                    </div>

                    <button type="submit" class="mt-6 w-full rounded-xl bg-emerald-800 px-5 py-3 font-bold text-white transition hover:bg-emerald-900">
                        Submit Review
                    </button>
                </form>
            </section>
        @endif
    </main>
@endsection
