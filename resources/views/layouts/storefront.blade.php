<div>
    <!-- When there is no desire, all things are at peace. - Laozi -->
</div>
<!DOCTYPE html>
<html lang="id" data-usd-idr-rate="{{ $usdIdrRate }}" data-currency-rates="{{ json_encode($currencyRates) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="@yield('meta_description', 'Book activities, day trips, and transfers in Bali. Choose a 30% deposit or pay later.')">
    <title>@yield('title', config('app.name').' | Bali Experiences')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-stone-50 text-slate-900 antialiased">
    <header
        data-mobile-auto-hide-header
        class="sticky top-0 z-50 border-b border-stone-200 bg-white transition-transform duration-300 ease-in-out motion-reduce:transition-none md:static md:z-auto md:transform-none"
    >
        <div class="mx-auto flex max-w-7xl items-center justify-between px-5 py-4 lg:px-8">
            <a href="{{ route('catalog.index') }}" class="text-xl font-black tracking-tight text-emerald-950">
                {{ config('app.name', 'Bali Trip') }}
            </a>
            <nav class="flex items-center gap-5 text-sm font-semibold text-slate-600">
                <a href="{{ route('catalog.all') }}" class="transition hover:text-emerald-800">Packages</a>
                <a href="{{ route('transfers.index') }}" class="transition hover:text-emerald-800">Transfers</a>
                <a href="{{ route('catalog.index') }}#cara-pesan" class="hidden transition hover:text-emerald-800 sm:inline">How to Book</a>
                <label for="currency-switch" class="sr-only">Display currency</label>
                <select id="currency-switch" data-currency-switch class="rounded-lg border border-stone-300 bg-white px-2 py-1.5 text-sm font-semibold text-slate-700 focus:border-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-100">
                    <option value="IDR">IDR</option>
                    <option value="USD">USD</option>
                    <option value="AUD">AUD</option>
                    <option value="SGD">SGD</option>
                </select>
            </nav>
        </div>
    </header>

    <main>
        @yield('content')
    </main>

    <footer class="mt-20 border-t border-stone-200 bg-white">
        <div class="mx-auto flex max-w-7xl flex-col gap-2 px-5 py-8 text-sm text-slate-500 sm:flex-row sm:items-center sm:justify-between lg:px-8">
            <span>{{ config('app.name', 'Bali Trip') }} | Bali travel experiences.</span>
            <a href="{{ route('catalog.index') }}" class="font-semibold text-emerald-800 hover:text-emerald-950">Explore packages</a>
        </div>
    </footer>
</body>
</html>
