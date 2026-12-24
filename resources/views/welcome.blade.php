@extends('layouts.public')

@section('content')
    @php
        $latestArticles = $latestNews ?? $latestArticles ?? collect();
        $leadStory = $leadStory ?? $latestArticles->first();
        $leftStories = $latestArticles->skip(1)->take(6);
        $breakingArticles = $breakingArticles ?? $latestArticles->where('is_breaking', true)->take(5);
        $trendingList = ($trendingArticles ?? $latestArticles->sortByDesc('view_count'))->take(6);
        $categorySections = \App\Models\Category::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->with(['articles' => function ($q): void {
                $q->published()
                    ->with(['featuredMedia', 'primaryCategory'])
                    ->orderByDesc('published_at')
                    ->limit(4);
            }])
            ->get()
            ->filter(fn ($cat) => $cat->articles->isNotEmpty())
            ->take(6);
    @endphp

    {{-- Breaking News Bar --}}
    @if (($breakingArticles ?? collect())->isNotEmpty())
        <div class="border-b border-[#e5e5e5] bg-[#fef2f2]">
            <div class="mx-auto flex max-w-[1320px] items-center gap-3 overflow-x-auto px-4 py-2 text-xs">
                <span class="shrink-0 bg-[#b91c1c] px-2 py-0.5 font-bold uppercase tracking-wider text-white">Breaking</span>
                <div class="flex items-center gap-6 whitespace-nowrap">
                    @foreach ($breakingArticles->take(5) as $breaking)
                        <a href="{{ route('news.show', $breaking) }}" class="font-semibold text-[#1a1a1a] hover:text-[#b91c1c]">
                            {{ $breaking->title }}
                        </a>
                    @endforeach
                </div>
            </div>
        </div>
    @endif

    <div class="mx-auto max-w-[1320px] px-4 py-6">
        {{-- 3-Column Indian Express Hero Grid --}}
        @if ($leadStory)
            <section class="grid gap-6 border-b border-[#e5e5e5] pb-8 lg:grid-cols-12" aria-label="Top Stories">
                {{-- Left Column: Latest Headlines --}}
                <div class="order-2 divide-y divide-[#e5e5e5] lg:order-1 lg:col-span-3 lg:border-r lg:border-[#e5e5e5] lg:pr-5">
                    @forelse ($leftStories as $story)
                        <article class="py-3.5 first:pt-0 last:pb-0">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-[#b91c1c]">
                                {{ $story->primaryCategory?->name ?? 'News' }}
                            </p>
                            <h2 class="mt-1 font-editorial text-[17px] font-bold leading-snug text-[#111]">
                                <a href="{{ route('news.show', $story) }}" class="hover:text-[#b91c1c]">{{ $story->title }}</a>
                            </h2>
                        </article>
                    @empty
                        <p class="text-sm text-[#666]">More stories coming soon.</p>
                    @endforelse
                </div>

                {{-- Center Column: Lead Hero Story --}}
                <div class="order-1 lg:order-2 lg:col-span-6 lg:border-r lg:border-[#e5e5e5] lg:pr-5">
                    <article>
                        <p class="text-xs font-bold uppercase tracking-wider text-[#b91c1c]">
                            {{ $leadStory->primaryCategory?->name ?? 'Top Story' }}
                        </p>
                        <h1 class="mt-1.5 font-editorial text-3xl font-black leading-[1.15] text-[#111] sm:text-4xl">
                            <a href="{{ route('news.show', $leadStory) }}" class="hover:text-[#b91c1c]">{{ $leadStory->title }}</a>
                        </h1>
                        @if ($leadStory->summary)
                            <p class="mt-3 text-[15px] leading-relaxed text-[#444]">{{ $leadStory->summary }}</p>
                        @endif
                        @if ($leadStory->featuredMedia)
                            <a href="{{ route('news.show', $leadStory) }}" class="mt-4 block overflow-hidden bg-[#f0f0f0]">
                                <img class="aspect-[16/10] w-full object-cover transition duration-300 hover:scale-[1.01]" src="{{ $leadStory->featuredMedia->url }}" alt="{{ $leadStory->featuredMedia->alt_text ?: $leadStory->title }}">
                            </a>
                        @endif
                    </article>
                </div>

                {{-- Right Column: Ad Slot & Trending / Most Read --}}
                <aside class="order-3 lg:col-span-3">
                    @if (!empty($siteSettings['adsense_enabled']) && !empty($siteSettings['adsense_slot_sidebar']))
                        <div class="mb-6 border border-[#e5e5e5] bg-[#f8f8f8] p-3 text-center">
                            <p class="mb-1 text-[10px] font-semibold uppercase tracking-[0.2em] text-[#888]">Advertisement</p>
                            <x-adsense-slot :slot="$siteSettings['adsense_slot_sidebar']" format="auto" class="my-0 text-center" />
                        </div>
                    @endif

                    <div class="border-t-2 border-[#111] pt-3">
                        <h2 class="text-xs font-black uppercase tracking-[0.16em] text-[#b91c1c]">Trending Now</h2>
                        <ol class="mt-3 divide-y divide-[#e5e5e5]">
                            @forelse ($trendingList as $index => $trend)
                                <li class="flex gap-3 py-3 first:pt-0 last:pb-0">
                                    <span class="font-editorial text-xl font-black text-[#d4d4d4]">{{ $index + 1 }}</span>
                                    <div>
                                        <p class="text-[10px] font-bold uppercase tracking-wider text-[#666]">{{ $trend->primaryCategory?->name ?? 'News' }}</p>
                                        <a href="{{ route('news.show', $trend) }}" class="mt-0.5 block font-editorial text-sm font-bold leading-snug text-[#111] hover:text-[#b91c1c]">
                                            {{ $trend->title }}
                                        </a>
                                    </div>
                                </li>
                            @empty
                                <li class="py-2 text-xs text-[#666]">No trending stories yet.</li>
                            @endforelse
                        </ol>
                    </div>
                </aside>
            </section>
        @else
            <section class="rounded border border-dashed border-[#d4d4d4] bg-white p-10 text-center">
                <h1 class="font-editorial text-2xl font-bold">No published news yet</h1>
                <p class="mt-2 text-sm text-[#666]">Publish articles from the admin panel to populate the front page.</p>
            </section>
        @endif

        {{-- Dynamic Category Sections --}}
        @foreach ($categorySections as $sectionCat)
            @php
                $catLead = $sectionCat->articles->first();
                $catRest = $sectionCat->articles->skip(1);
            @endphp
            <section class="mt-8 border-b border-[#e5e5e5] pb-8 last:border-b-0">
                <div class="mb-4 flex items-baseline justify-between border-b-2 border-[#111] pb-2">
                    <h2 class="font-editorial text-xl font-black uppercase tracking-tight text-[#111]">
                        <a href="{{ route('news.category', $sectionCat) }}" class="hover:text-[#b91c1c]">{{ $sectionCat->name }}</a>
                    </h2>
                    <a href="{{ route('news.category', $sectionCat) }}" class="text-xs font-bold uppercase tracking-wider text-[#b91c1c] hover:underline">More &rarr;</a>
                </div>

                <div class="grid gap-6 md:grid-cols-12">
                    @if ($catLead)
                        <article class="md:col-span-5">
                            @if ($catLead->featuredMedia)
                                <a href="{{ route('news.show', $catLead) }}" class="block overflow-hidden bg-[#f0f0f0]">
                                    <img class="aspect-[16/10] w-full object-cover" src="{{ $catLead->featuredMedia->url }}" alt="{{ $catLead->featuredMedia->alt_text ?: $catLead->title }}">
                                </a>
                            @endif
                            <h3 class="mt-3 font-editorial text-xl font-bold leading-snug text-[#111]">
                                <a href="{{ route('news.show', $catLead) }}" class="hover:text-[#b91c1c]">{{ $catLead->title }}</a>
                            </h3>
                            @if ($catLead->summary)
                                <p class="mt-2 text-sm leading-relaxed text-[#555]">{{ $catLead->summary }}</p>
                            @endif
                        </article>
                    @endif

                    <div class="grid gap-4 divide-y divide-[#e5e5e5] md:col-span-7 md:grid-cols-3 md:divide-y-0">
                        @foreach ($catRest as $item)
                            <article class="pt-3 md:pt-0">
                                @if ($item->featuredMedia)
                                    <a href="{{ route('news.show', $item) }}" class="mb-2 block overflow-hidden bg-[#f0f0f0]">
                                        <img class="aspect-[16/10] w-full object-cover" src="{{ $item->featuredMedia->thumbnail_url }}" alt="{{ $item->featuredMedia->alt_text ?: $item->title }}">
                                    </a>
                                @endif
                                <h3 class="font-editorial text-base font-bold leading-snug text-[#111]">
                                    <a href="{{ route('news.show', $item) }}" class="hover:text-[#b91c1c]">{{ $item->title }}</a>
                                </h3>
                                <p class="mt-1.5 text-[11px] text-[#777]">{{ $item->published_at?->diffForHumans() }}</p>
                            </article>
                        @endforeach
                    </div>
                </div>
            </section>
        @endforeach

        {{-- Video / YouTube Section --}}
        @if ($siteSettings['youtube_playlist_embed_url'])
            <section class="mt-8 border-t-2 border-[#111] pt-6">
                <div class="mb-4 flex items-baseline justify-between">
                    <h2 class="font-editorial text-xl font-black uppercase tracking-tight text-[#111]">Videos</h2>
                    @if ($siteSettings['youtube_playlist_url'])
                        <a href="{{ $siteSettings['youtube_playlist_url'] }}" target="_blank" rel="noopener noreferrer" class="text-xs font-bold uppercase tracking-wider text-[#b91c1c] hover:underline">Watch on YouTube &rarr;</a>
                    @endif
                </div>
                <div class="aspect-video w-full overflow-hidden rounded bg-black">
                    <iframe class="h-full w-full" src="{{ $siteSettings['youtube_playlist_embed_url'] }}" title="YouTube video playlist" allowfullscreen loading="lazy"></iframe>
                </div>
            </section>
        @endif
    </div>
@endsection
