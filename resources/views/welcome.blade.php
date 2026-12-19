<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f6f5f1">
    <meta name="description" content="{{ $siteSettings['seo_description'] }}">
    @if ($siteSettings['seo_keywords'] !== '')
        <meta name="keywords" content="{{ $siteSettings['seo_keywords'] }}">
    @endif
    @if ($siteSettings['favicon_url'])
        <link rel="icon" href="{{ $siteSettings['favicon_url'] }}">
    @endif
    <title>{{ $siteSettings['seo_title'] }}</title>
    @fonts
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
    <x-adsense-head />
</head>
<body class="bg-paper font-sans text-ink antialiased">
    <header>
        <div class="mx-auto w-[calc(100%-2rem)] max-w-[1320px] md:w-[calc(100%-4rem)]">
            <div class="flex min-h-[37px] items-center justify-between border-b border-line text-[10px] tracking-[.08em] text-muted uppercase">
                <p>Independent journalism. A clearer point of view.</p>
                <div class="flex gap-2.5 md:gap-5">
                    <span>{{ now()->format('l, j F') }}</span>
                    <span class="hidden sm:inline">India edition</span>
                </div>
            </div>
            <div class="flex min-h-[88px] items-center justify-between gap-6 md:min-h-[112px]">
                <a class="inline-flex items-center gap-2.5" href="{{ route('home') }}" aria-label="Aryavarth News home">
                    @if ($siteSettings['logo_url'])
                        <img class="max-h-14 max-w-[220px] object-contain" src="{{ $siteSettings['logo_url'] }}" alt="The Aryavarth Express">
                    @else
                        <span class="grid size-[37px] shrink-0 place-items-center bg-red text-[23px] leading-none font-bold text-white md:size-[43px] md:text-[27px]" aria-hidden="true">अ</span>
                        <span>
                            <span class="block font-editorial text-[30px] leading-none font-bold tracking-[-.055em] md:text-[37px]">Aryavarth</span>
                            <span class="mt-[7px] block text-[7px] tracking-[.17em] text-muted uppercase md:text-[9px]">News · Ideas · Perspectives</span>
                        </span>
                    @endif
                </a>
                <p class="hidden max-w-[190px] text-right font-editorial text-sm leading-relaxed text-muted italic sm:block">“The first duty of a newspaper is to be understood.”</p>
            </div>
        </div>
        <div class="border-y border-line border-t-ink">
            <nav class="mx-auto flex min-h-[47px] w-[calc(100%-2rem)] max-w-[1320px] items-center justify-between gap-4 md:w-[calc(100%-4rem)]" aria-label="Main navigation">
                <div class="flex items-center gap-5 overflow-x-auto [scrollbar-width:none] md:gap-[clamp(19px,3.2vw,45px)] [&::-webkit-scrollbar]:hidden">
                    <a class="shrink-0 text-[10px] font-bold text-[#464741] transition-colors hover:text-red focus-visible:text-red md:text-[11px]" href="{{ route('home') }}">Latest</a>
                    @foreach ($newsCategories as $newsCategory)
                        <a class="shrink-0 text-[10px] font-bold text-[#464741] transition-colors hover:text-red focus-visible:text-red md:text-[11px]" href="{{ route('news.category', $newsCategory) }}">{{ $newsCategory->name }}</a>
                    @endforeach
                    <a class="shrink-0 text-[10px] font-bold text-[#464741] transition-colors hover:text-red focus-visible:text-red md:text-[11px]" href="{{ route('epaper.index') }}">E-paper</a>
                </div>
                <div class="flex shrink-0 items-center gap-2.5 md:gap-[15px]">
                    <a class="inline-flex items-center gap-[7px] text-[11px] text-[#464741]" href="#latest" aria-label="Explore the latest stories">
                        <svg class="size-[15px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                            <circle cx="10.8" cy="10.8" r="6.8"></circle>
                            <path d="m16 16 5 5"></path>
                        </svg>
                        <span class="hidden sm:inline">Explore</span>
                    </a>
                    <a class="bg-ink px-2.5 py-[9px] text-[9px] font-bold tracking-[.07em] text-white uppercase transition-colors hover:bg-red sm:px-[15px] md:text-[10px]" href="#newsletter">Get the briefing</a>
                </div>
            </nav>
        </div>
    </header>

    <main id="home" class="mx-auto w-[calc(100%-2rem)] max-w-[1320px] md:w-[calc(100%-4rem)]">
        <div class="flex min-h-[41px] items-center gap-2.5 overflow-hidden border-b border-line whitespace-nowrap">
            <span class="shrink-0 bg-red px-2 py-1.5 text-[8px] font-bold tracking-[.12em] text-white uppercase md:text-[9px]">The daily edit</span>
            <p class="truncate font-editorial text-[11px] text-[#4a4b46] md:text-[13px]">
                A thoughtful start to the stories shaping our world <span class="mx-[5px] text-red" aria-hidden="true">◆</span> Reporting with context, curiosity and care
            </p>
        </div>

        @if ($latestNews->isNotEmpty())
            <section id="latest" class="border-b border-ink py-6 md:py-8" aria-labelledby="latest-news-title">
                <div class="mb-5 flex items-baseline justify-between gap-4 border-b border-ink pb-3">
                    <h1 id="latest-news-title" class="font-editorial text-3xl font-medium tracking-[-.035em]">Latest news</h1>
                    <span class="text-[10px] font-semibold text-red">The Aryavarth Express</span>
                </div>
                <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($latestNews as $newsItem)
                        <article class="min-w-0">
                            <a class="group block aspect-[16/10] overflow-hidden bg-[#e3e1da]" href="{{ route('news.show', $newsItem) }}">
                                @if ($newsItem->featuredMedia)
                                    <img class="size-full object-cover transition-transform duration-500 group-hover:scale-[1.035]" src="{{ $newsItem->featuredMedia->thumbnail_url }}" alt="{{ $newsItem->featuredMedia->alt_text }}" loading="lazy">
                                @endif
                            </a>
                            <p class="mt-4 text-[9px] font-bold tracking-[.16em] text-red uppercase">{{ $newsItem->primaryCategory?->name ?? 'News' }}</p>
                            <h2 class="mt-2 font-editorial text-xl leading-tight font-semibold tracking-[-.025em]">
                                <a class="hover:text-red" href="{{ route('news.show', $newsItem) }}">{{ $newsItem->title }}</a>
                            </h2>
                            <p class="mt-2 text-xs font-semibold text-red">The Aryavarth Express</p>
                            <p class="mt-2 line-clamp-3 font-editorial text-sm leading-relaxed text-muted">{{ $newsItem->summary }}</p>
                            <a class="mt-3 inline-flex items-center gap-1.5 text-xs font-semibold text-muted hover:text-red" href="{{ route('news.show', $newsItem) }}#reader-rating" aria-label="Rate {{ $newsItem->title }}">
                                <span class="text-amber-500" aria-hidden="true">★</span>
                                @if ($newsItem->ratings_count > 0)
                                    {{ number_format((float) $newsItem->ratings_avg_rating, 1) }} / 5 · {{ $newsItem->ratings_count }} {{ $newsItem->ratings_count === 1 ? 'rating' : 'ratings' }}
                                @else
                                    Be the first to rate
                                @endif
                            </a>
                            <time class="mt-3 block text-[10px] text-muted" datetime="{{ $newsItem->published_at?->toAtomString() }}">{{ $newsItem->published_at?->diffForHumans() }}</time>
                        </article>
                    @endforeach
                </div>
            </section>
        @else
            <section id="latest" class="border-b border-ink py-16 md:py-24" aria-labelledby="empty-news-title">
                <div class="mx-auto max-w-2xl text-center">
                    <p class="text-[10px] font-bold tracking-[.16em] text-red uppercase">The Aryavarth Express</p>
                    <h1 id="empty-news-title" class="mt-3 font-editorial text-3xl font-semibold tracking-[-.035em] md:text-4xl">No published news just yet</h1>
                    <p class="mt-3 text-sm leading-6 text-muted">Please check back soon for the latest stories from our newsroom.</p>
                    <a class="mt-6 inline-flex rounded-full bg-ink px-5 py-3 text-sm font-semibold text-white transition-colors hover:bg-red" href="{{ route('epaper.index') }}">Browse e-paper editions</a>
                </div>
            </section>
        @endif

        <section class="mb-8 flex flex-col items-start gap-[17px] bg-[#e9e7df] p-[22px] md:mb-[45px] md:flex-row md:items-center md:justify-between md:gap-[30px] md:px-8 md:py-[27px]" id="newsletter" aria-labelledby="newsletter-title">
            <div class="max-w-[560px]">
                <span class="text-[10px] font-bold tracking-[.16em] text-red uppercase">The Aryavarth briefing</span>
                <h2 id="newsletter-title" class="my-1.5 font-editorial text-2xl font-medium tracking-[-.03em] md:text-[27px]">A better read on your day.</h2>
                <p class="text-xs leading-relaxed text-[#72736d]">Our editors' pick of the stories, ideas and perspectives worth knowing about.</p>
            </div>
            <a class="shrink-0 bg-red px-[18px] py-[13px] text-[10px] font-bold tracking-[.08em] text-white uppercase hover:bg-[#a92c23]" href="mailto:{{ $siteSettings['contact_email'] }}?subject=The%20Aryavarth%20briefing">Get in touch&nbsp; →</a>
        </section>
    </main>

    <footer class="border-t border-ink">
        <div class="mx-auto flex min-h-[80px] w-[calc(100%-2rem)] flex-col justify-center gap-3 text-[10px] text-muted md:w-[calc(100%-4rem)] md:max-w-[1320px] md:flex-row md:items-center md:justify-between">
            <a class="font-editorial text-[17px] font-bold text-ink" href="#home">Aryavarth News</a>
            <span>Independent journalism, with care.</span>
            <nav class="flex flex-wrap gap-3 md:gap-[18px]" aria-label="Footer navigation">
                <a class="hover:text-red" href="{{ route('epaper.index') }}">E-paper</a>
                <a class="hover:text-red" href="mailto:{{ $siteSettings['contact_email'] }}">Contact</a>
                <a class="hover:text-red" href="#home">Back to top ↑</a>
            </nav>
            <span>© {{ date('Y') }} Aryavarth</span>
        </div>
    </footer>
</body>
</html>
