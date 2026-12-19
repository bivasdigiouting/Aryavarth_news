<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="{{ $edition->description ?: $siteSettings['seo_description'] }}">
    @if ($siteSettings['seo_keywords'] !== '')
        <meta name="keywords" content="{{ $siteSettings['seo_keywords'] }}">
    @endif
    @if ($siteSettings['favicon_url'])
        <link rel="icon" href="{{ $siteSettings['favicon_url'] }}">
    @endif
    <title>{{ $edition->title }} | {{ $siteSettings['seo_title'] }}</title>
    @fonts
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
    <x-adsense-head />
</head>
<body class="min-h-screen bg-paper font-sans text-ink antialiased">
    <header class="border-b border-line">
        <div class="mx-auto flex min-h-20 w-[calc(100%-2rem)] max-w-6xl items-center justify-between gap-4">
            <a class="font-editorial text-2xl font-bold" href="{{ route('home') }}">
                @if ($siteSettings['logo_url'])
                    <img class="max-h-12 max-w-[200px] object-contain" src="{{ $siteSettings['logo_url'] }}" alt="The Aryavarth Express">
                @else
                    Aryavarth
                @endif
            </a>
            <a class="text-sm font-semibold text-red hover:underline" href="{{ route('epaper.index') }}">All e-paper editions</a>
        </div>
    </header>
    <main class="mx-auto w-[calc(100%-2rem)] max-w-6xl py-8 md:py-12">
        <p class="text-xs font-bold uppercase tracking-[0.16em] text-red">{{ $edition->edition_name ?: $edition->region ?: 'E-paper edition' }}</p>
        <h1 class="mt-3 font-editorial text-3xl font-bold tracking-tight md:text-5xl">{{ $edition->title }}</h1>
        <p class="mt-3 text-sm font-semibold text-red">The Aryavarth Express</p>
        <p class="mt-2 text-sm text-muted">{{ $edition->edition_date->format('F j, Y') }}</p>
        @if ($edition->description)
            <p class="mt-4 max-w-3xl text-sm leading-6 text-muted">{{ $edition->description }}</p>
        @endif
        <div class="mt-6 flex flex-wrap gap-3">
            <a class="rounded-full border border-ink/15 px-4 py-2 text-sm font-semibold hover:border-red hover:text-red" href="{{ route('epaper.index') }}">Back to editions</a>
        </div>
        <iframe class="mt-6 h-[75vh] min-h-[540px] w-full rounded-xl border border-ink/15 bg-white" src="{{ route('epaper.pdf', $edition) }}" title="{{ $edition->title }} e-paper PDF"></iframe>
        <p class="mt-3 text-xs text-muted">If the PDF does not display in your browser, use the download link when available.</p>
    </main>
    <footer class="border-t border-line">
        <div class="mx-auto flex min-h-16 w-[calc(100%-2rem)] max-w-6xl items-center justify-between gap-4 text-xs text-muted">
            <span>The Aryavarth Express</span>
            <a class="font-semibold hover:text-red" href="mailto:{{ $siteSettings['contact_email'] }}">Contact</a>
            <a class="font-semibold hover:text-red" href="{{ route('home') }}">Latest news</a>
        </div>
    </footer>
</body>
</html>
