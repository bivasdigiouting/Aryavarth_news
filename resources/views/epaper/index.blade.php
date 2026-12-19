<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="{{ $siteSettings['seo_description'] }}">
    @if ($siteSettings['seo_keywords'] !== '')
        <meta name="keywords" content="{{ $siteSettings['seo_keywords'] }}">
    @endif
    @if ($siteSettings['favicon_url'])
        <link rel="icon" href="{{ $siteSettings['favicon_url'] }}">
    @endif
    <title>E-paper | {{ $siteSettings['seo_title'] }}</title>
    @fonts
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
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
            <nav class="flex items-center gap-4 text-sm">
                <a class="font-semibold hover:text-red" href="{{ route('home') }}">Latest news</a>
                <span class="font-semibold text-red">E-paper</span>
            </nav>
        </div>
    </header>
    <main class="mx-auto w-[calc(100%-2rem)] max-w-6xl py-10 md:py-14">
        <p class="text-xs font-bold uppercase tracking-[0.16em] text-red">The printed edition, online</p>
        <h1 class="mt-3 font-editorial text-4xl font-bold tracking-tight md:text-5xl">E-paper editions</h1>
        <p class="mt-3 text-sm font-semibold text-red">The Aryavarth Express</p>

        <section class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-3" aria-label="Published e-paper editions">
            @forelse ($editions as $edition)
                <article class="grid content-start gap-4 rounded-2xl border border-ink/10 bg-white p-5">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wide text-red">{{ $edition->edition_name ?: $edition->region ?: 'Daily edition' }}</p>
                        <h2 class="mt-2 font-editorial text-2xl font-bold leading-tight">
                            <a class="hover:text-red" href="{{ route('epaper.show', $edition) }}">{{ $edition->title }}</a>
                        </h2>
                        <p class="mt-2 text-sm font-semibold text-red">The Aryavarth Express</p>
                        <p class="mt-2 text-xs text-muted">{{ $edition->edition_date->format('F j, Y') }}</p>
                        @if ($edition->description)
                            <p class="mt-3 text-sm leading-6 text-muted">{{ $edition->description }}</p>
                        @endif
                    </div>
                    <div class="flex flex-wrap gap-3">
                        <a class="rounded-full bg-ink px-4 py-2 text-xs font-semibold text-white hover:bg-red" href="{{ route('epaper.show', $edition) }}">Read edition</a>
                    </div>
                </article>
            @empty
                <p class="rounded-2xl border border-dashed border-ink/20 bg-white p-8 text-sm text-muted sm:col-span-2 lg:col-span-3">No published e-paper editions are available yet.</p>
            @endforelse
        </section>
        <div class="mt-8">{{ $editions->links() }}</div>
    </main>
    <footer class="border-t border-line">
        <div class="mx-auto flex min-h-16 w-[calc(100%-2rem)] max-w-6xl items-center justify-between gap-4 text-xs text-muted">
            <span>The Aryavarth Express</span>
            <a class="font-semibold hover:text-red" href="mailto:{{ $siteSettings['contact_email'] }}">Contact</a>
            <a class="font-semibold hover:text-red" href="{{ route('home') }}">Back to news</a>
        </div>
    </footer>
</body>
</html>
