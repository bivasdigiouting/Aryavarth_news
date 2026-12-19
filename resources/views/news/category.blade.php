<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="{{ $category->meta_description ?: $siteSettings['seo_description'] }}">
    @if ($siteSettings['seo_keywords'] !== '')
        <meta name="keywords" content="{{ $siteSettings['seo_keywords'] }}">
    @endif
    @if ($siteSettings['favicon_url'])
        <link rel="icon" href="{{ $siteSettings['favicon_url'] }}">
    @endif
    <title>{{ $category->meta_title ?: $category->name.' News | '.$siteSettings['seo_title'] }}</title>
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
            <nav class="flex items-center gap-4 text-sm">
                <a class="font-semibold hover:text-red" href="{{ route('home') }}">Latest</a>
                <a class="font-semibold text-red" href="{{ route('epaper.index') }}">E-paper</a>
            </nav>
        </div>
    </header>
    <main class="mx-auto w-[calc(100%-2rem)] max-w-6xl py-10 md:py-14">
        <p class="text-xs font-bold uppercase tracking-[0.16em] text-red">News category</p>
        <h1 class="mt-3 font-editorial text-4xl font-bold tracking-tight md:text-5xl">{{ $category->name }} News</h1>
        <p class="mt-3 text-sm font-semibold text-red">The Aryavarth Express</p>

        @if ($subcategories->isNotEmpty())
            <nav class="mt-6 flex flex-wrap gap-2" aria-label="Subcategories">
                @foreach ($subcategories as $subcategory)
                    <a class="rounded-full border border-ink/15 bg-white px-4 py-2 text-xs font-semibold hover:border-red hover:text-red" href="{{ route('news.category', $subcategory) }}">{{ $subcategory->name }}</a>
                @endforeach
            </nav>
        @endif

        <section class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-3" aria-label="{{ $category->name }} news stories">
            @forelse ($articles as $article)
                <article class="overflow-hidden rounded-2xl border border-ink/10 bg-white">
                    <a class="block aspect-[16/10] bg-ink/5" href="{{ route('news.show', $article) }}">
                        @if ($article->featuredMedia)
                            <img class="size-full object-cover" src="{{ $article->featuredMedia->thumbnail_url }}" alt="{{ $article->featuredMedia->alt_text }}" loading="lazy">
                        @endif
                    </a>
                    <div class="p-5">
                        <p class="text-[9px] font-bold uppercase tracking-[0.16em] text-red">{{ $article->primaryCategory?->name ?? $category->name }}</p>
                        <h2 class="mt-2 font-editorial text-xl font-bold leading-tight">
                            <a class="hover:text-red" href="{{ route('news.show', $article) }}">{{ $article->title }}</a>
                        </h2>
                        <p class="mt-2 text-xs font-semibold text-red">The Aryavarth Express</p>
                        <p class="mt-3 line-clamp-3 text-sm leading-6 text-muted">{{ $article->summary }}</p>
                        <time class="mt-4 block text-xs text-muted" datetime="{{ $article->published_at?->toAtomString() }}">{{ $article->published_at?->format('F j, Y') }}</time>
                    </div>
                </article>
            @empty
                <p class="rounded-2xl border border-dashed border-ink/20 bg-white p-8 text-sm text-muted sm:col-span-2 lg:col-span-3">There are no published stories in this category yet.</p>
            @endforelse
        </section>
        <div class="mt-8">{{ $articles->links() }}</div>
    </main>
    <footer class="border-t border-line">
        <div class="mx-auto flex min-h-16 w-[calc(100%-2rem)] max-w-6xl items-center justify-between gap-4 text-xs text-muted">
            <span>The Aryavarth Express</span>
            <a class="font-semibold hover:text-red" href="mailto:{{ $siteSettings['contact_email'] }}">Contact</a>
            <a class="font-semibold hover:text-red" href="{{ route('home') }}">Back to latest news</a>
        </div>
    </footer>
</body>
</html>
