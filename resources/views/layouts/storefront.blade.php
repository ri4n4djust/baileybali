<div>
    <!-- When there is no desire, all things are at peace. - Laozi -->
</div>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="@yield('meta_description', 'Book activities, day trips, and transfers in Bali. Choose a 30% deposit or pay later.')">
    <title>@yield('title', config('app.name').' | Bali Experiences')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-stone-50 text-slate-900 antialiased">
    <header class="border-b border-stone-200 bg-white">
        <div class="mx-auto flex max-w-7xl items-center justify-between px-5 py-4 lg:px-8">
            <a href="{{ route('catalog.index') }}" class="text-xl font-black tracking-tight text-emerald-950">
                {{ config('app.name', 'Bali Trip') }}
            </a>
            <nav class="flex items-center gap-5 text-sm font-semibold text-slate-600">
                <a href="{{ route('catalog.index') }}#produk" class="transition hover:text-emerald-800">Packages</a>
                <a href="{{ route('transfers.index') }}" class="transition hover:text-emerald-800">Transfers</a>
                <a href="{{ route('catalog.index') }}#cara-pesan" class="hidden transition hover:text-emerald-800 sm:inline">How to Book</a>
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
