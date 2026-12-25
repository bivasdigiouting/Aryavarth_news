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
                            <h2 class="mt-1 font-editorial text-lg font-bold leading-snug text-[#111]">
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
                        <h1 class="mt-1.5 font-editorial text-2xl font-black leading-tight text-[#111] sm:text-3xl">
                            <a href="{{ route('news.show', $leadStory) }}" class="hover:text-[#b91c1c]">{{ $leadStory->title }}</a>
                        </h1>
                        @if ($leadStory->summary)
                            <p class="mt-3 text-base leading-relaxed text-[#444]">{{ $leadStory->summary }}</p>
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

        {{-- Live Cricket & Football Scores --}}
        <x-live-sports-strip />

        {{-- Today's Cartoon & Reader Poll --}}
        @php
            $activeCartoon = \App\Models\Cartoon::query()->where('is_active', true)->latest('posted_at')->first();
            $activePoll = \App\Models\Poll::query()->where('is_active', true)->with('options')->latest()->first();
        @endphp
        @if ($activeCartoon || $activePoll)
            <section class="my-8 grid gap-6 border-b border-[#e5e5e5] pb-8 md:grid-cols-12" aria-label="Cartoon and Reader Poll">
                @if ($activeCartoon)
                    <div class="{{ $activePoll ? 'md:col-span-6' : 'md:col-span-12' }} rounded-xl border border-[#e5e5e5] bg-white p-5">
                        <p class="text-xs font-black uppercase tracking-[0.16em] text-[#b91c1c]">Today's Cartoon</p>
                        @if ($activeCartoon->title)
                            <h2 class="mt-1 font-editorial text-xl font-bold text-[#111]">{{ $activeCartoon->title }}</h2>
                        @endif
                        <div class="mt-3 overflow-hidden rounded-lg bg-[#f8f8f8]">
                            <img class="max-h-80 w-full object-contain" src="{{ $activeCartoon->image_url }}" alt="{{ $activeCartoon->title ?: "Today's Cartoon" }}" loading="lazy">
                        </div>
                        @if ($activeCartoon->short_story)
                            <p class="mt-3 text-sm leading-relaxed text-[#444]">{{ $activeCartoon->short_story }}</p>
                        @endif
                    </div>
                @endif

                @if ($activePoll)
                    @php
                        $hasVoted = session()->has("voted_poll_{$activePoll->id}");
                        $totalVotes = max(1, $activePoll->options->sum('votes'));
                    @endphp
                    <div class="{{ $activeCartoon ? 'md:col-span-6' : 'md:col-span-12' }} rounded-xl border border-[#e5e5e5] bg-white p-5">
                        <p class="text-xs font-black uppercase tracking-[0.16em] text-[#b91c1c]">Reader Poll</p>
                        <h2 class="mt-1 font-editorial text-xl font-bold text-[#111]">{{ $activePoll->question }}</h2>
                        @if ($hasVoted)
                            <div class="mt-4 grid gap-3">
                                @foreach ($activePoll->options as $opt)
                                    @php $pct = round(($opt->votes / $totalVotes) * 100); @endphp
                                    <div>
                                        <div class="flex justify-between text-sm font-semibold text-[#111]">
                                            <span>{{ $opt->label }}</span>
                                            <span>{{ $pct }}%</span>
                                        </div>
                                        <div class="mt-1 h-2.5 w-full overflow-hidden rounded-full bg-[#e5e5e5]">
                                            <div class="h-full bg-[#b91c1c]" style="width: {{ $pct }}%"></div>
                                        </div>
                                    </div>
                                @endforeach
                                <p class="mt-1 text-xs text-[#666]">Total votes: {{ $activePoll->options->sum('votes') }}</p>
                            </div>
                        @else
                            <form class="mt-4 grid gap-2.5" method="POST" action="{{ route('polls.vote', $activePoll) }}">
                                @csrf
                                @foreach ($activePoll->options as $opt)
                                    <label class="flex cursor-pointer items-center gap-3 rounded-lg border border-[#e5e5e5] px-4 py-2.5 text-sm font-semibold hover:border-[#b91c1c]">
                                        <input type="radio" name="option_id" value="{{ $opt->id }}" required class="accent-[#b91c1c]">
                                        <span>{{ $opt->label }}</span>
                                    </label>
                                @endforeach
                                <button type="submit" class="mt-2 w-fit rounded-full bg-[#111] px-5 py-2 text-xs font-bold uppercase tracking-wider text-white hover:bg-[#b91c1c]">
                                    Vote
                                </button>
                            </form>
                        @endif
                    </div>
                @endif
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

        {{-- Video / YouTube Section (Indian Express Style) --}}
        @if ($siteSettings['youtube_playlist_embed_url'])
            @php
                $ytPlaylistId = \App\Support\SiteSettings::youtubePlaylistId(\App\Models\Setting::get('site.youtube_playlist_id'));
                $ytVideos = [];
                if ($ytPlaylistId) {
                    $ytVideos = \Illuminate\Support\Facades\Cache::remember("yt_playlist_{$ytPlaylistId}", 900, function () use ($ytPlaylistId) {
                        try {
                            $res = \Illuminate\Support\Facades\Http::timeout(4)->get("https://www.youtube.com/feeds/videos.xml?playlist_id={$ytPlaylistId}");
                            if ($res->successful()) {
                                $xml = @simplexml_load_string($res->body(), 'SimpleXMLElement', LIBXML_NOCDATA);
                                if ($xml && isset($xml->entry)) {
                                    $items = [];
                                    foreach ($xml->entry as $entry) {
                                        $yt = $entry->children('http://www.youtube.com/xml/schemas/2015');
                                        $vidId = (string) ($yt->videoId ?? '');
                                        if ($vidId !== '') {
                                            $items[] = [
                                                'id' => $vidId,
                                                'title' => (string) $entry->title,
                                                'thumb' => "https://i.ytimg.com/vi/{$vidId}/hqdefault.jpg",
                                            ];
                                        }
                                        if (count($items) >= 5) break;
                                    }
                                    return $items;
                                }
                            }
                        } catch (\Throwable) {}
                        return [];
                    });
                }
                $leadVideo = $ytVideos[0] ?? null;
                $gridVideos = array_slice($ytVideos, 1, 4);
            @endphp
            <section class="-mx-4 mt-10 bg-[#232b3b] px-4 py-8 text-white sm:mx-0 sm:rounded-xl sm:px-6" aria-label="Videos">
                <div class="mb-5 flex items-center justify-between">
                    <a href="{{ $siteSettings['youtube_playlist_url'] ?: '#' }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 text-sm font-black uppercase tracking-wider text-white hover:text-[#facc15]">
                        <span>Videos</span>
                        <span>&rsaquo;</span>
                    </a>
                </div>

                @if ($leadVideo)
                    <div class="grid gap-6 lg:grid-cols-12">
                        {{-- Left Featured Video --}}
                        <div class="lg:col-span-6">
                            <div class="relative aspect-video w-full overflow-hidden rounded-lg bg-black">
                                <iframe id="ie-main-yt-player" class="h-full w-full" src="https://www.youtube-nocookie.com/embed/{{ $leadVideo['id'] }}?rel=0" title="{{ $leadVideo['title'] }}" allowfullscreen loading="lazy"></iframe>
                            </div>
                            <h3 id="ie-main-yt-title" class="mt-3 font-editorial text-xl font-bold leading-snug text-white">
                                {{ $leadVideo['title'] }}
                            </h3>
                        </div>

                        {{-- Right 2x2 Video Grid --}}
                        <div class="grid gap-4 sm:grid-cols-2 lg:col-span-6">
                            @foreach ($gridVideos as $vid)
                                <button type="button"
                                        onclick="document.getElementById('ie-main-yt-player').src='https://www.youtube-nocookie.com/embed/{{ $vid['id'] }}?autoplay=1&rel=0'; document.getElementById('ie-main-yt-title').textContent={{ json_encode($vid['title']) }};"
                                        class="group text-left">
                                    <div class="relative aspect-video w-full overflow-hidden rounded-md bg-black">
                                        <img src="{{ $vid['thumb'] }}" alt="{{ $vid['title'] }}" class="h-full w-full object-cover transition duration-300 group-hover:scale-105" loading="lazy">
                                        <span class="absolute bottom-2 right-2 flex h-7 w-9 items-center justify-center rounded bg-[#dc2626] text-white shadow">
                                            <svg class="h-3.5 w-3.5 fill-current" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                                        </span>
                                    </div>
                                    <p class="mt-2 line-clamp-3 font-editorial text-sm font-semibold leading-snug text-[#e5e7eb] group-hover:text-white">
                                        {{ $vid['title'] }}
                                    </p>
                                </button>
                            @endforeach
                        </div>
                    </div>
                @else
                    <div class="aspect-video w-full overflow-hidden rounded-lg bg-black">
                        <iframe class="h-full w-full" src="{{ $siteSettings['youtube_playlist_embed_url'] }}" title="YouTube video playlist" allowfullscreen loading="lazy"></iframe>
                    </div>
                @endif
            </section>
        @endif
    </div>
@endsection
