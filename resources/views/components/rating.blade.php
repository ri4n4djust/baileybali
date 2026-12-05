@props([
    'rating' => 0,
    'count' => 0,
])

<div {{ $attributes->merge(['class' => 'inline-flex items-center gap-2']) }} role="img" aria-label="{{ number_format((float) $rating, 1) }} out of 5, {{ $count }} reviews">
    <span class="inline-flex items-center gap-0.5 text-amber-400" aria-hidden="true">
        @for ($star = 0; $star < 5; $star++)
            <svg class="size-4 {{ $star < (int) round((float) $rating) ? 'fill-current' : 'fill-stone-200 text-stone-200' }}" viewBox="0 0 24 24">
                <path d="m12 2.75 2.9 5.88 6.49.94-4.7 4.58 1.11 6.47L12 17.57l-5.8 3.05 1.11-6.47-4.7-4.58 6.49-.94L12 2.75Z" />
            </svg>
        @endfor
    </span>
    @if ((int) $count > 0)
        <span class="text-sm font-bold text-slate-900">{{ number_format((float) $rating, 1) }}</span>
        <span class="text-xs text-slate-500">({{ $count }})</span>
    @else
        <span class="text-xs text-slate-500">No reviews yet</span>
    @endif
</div>
