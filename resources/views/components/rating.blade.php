@props(['rating' => '4.8'])

<div {{ $attributes->merge(['class' => 'inline-flex items-center gap-2']) }} role="img" aria-label="Sample rating: {{ $rating }} out of 5">
    <span class="inline-flex items-center gap-0.5 text-amber-400" aria-hidden="true">
        @for ($star = 0; $star < 5; $star++)
            <svg class="size-4 fill-current" viewBox="0 0 24 24">
                <path d="m12 2.75 2.9 5.88 6.49.94-4.7 4.58 1.11 6.47L12 17.57l-5.8 3.05 1.11-6.47-4.7-4.58 6.49-.94L12 2.75Z" />
            </svg>
        @endfor
    </span>
    <span class="text-sm font-bold text-slate-900">{{ $rating }}</span>
    <span class="rounded-full bg-amber-50 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide text-amber-800">Sample</span>
</div>
