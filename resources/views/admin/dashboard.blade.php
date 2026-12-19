@extends('admin.layouts.app')

@section('title', 'Analytics dashboard')

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-5">
        <div>
            <p class="text-xs font-bold tracking-[.15em] text-red uppercase">Admin analytics</p>
            <h1 class="mt-2 font-editorial text-4xl font-semibold tracking-tight">Newsroom dashboard</h1>
            <p class="mt-2 text-sm text-muted">Audience, engagement, trend, and SEO performance from {{ $start->format('M j, Y') }} to today.</p>
        </div>
        <form class="flex items-center gap-2" method="GET" action="{{ route('admin.dashboard') }}">
            <label class="sr-only" for="analytics-period">Reporting period</label>
            <select class="rounded-lg border border-line bg-white px-3 py-2 text-sm" id="analytics-period" name="period">
                <option value="7" @selected($period === 7)>Last 7 days</option>
                <option value="30" @selected($period === 30)>Last 30 days</option>
                <option value="90" @selected($period === 90)>Last 90 days</option>
            </select>
            <button class="rounded-lg bg-ink px-4 py-2 text-sm font-semibold text-white hover:bg-red" type="submit">Apply</button>
        </form>
    </div>

    <section class="mt-8 grid gap-4 sm:grid-cols-2 xl:grid-cols-3" aria-label="Today's overview">
        <article class="rounded-2xl border border-line bg-white p-5">
            <p class="text-xs font-semibold tracking-wider text-muted uppercase">Views today</p>
            <p class="mt-3 font-editorial text-3xl font-semibold">{{ number_format($overview['today_views']) }}</p>
        </article>
        <article class="rounded-2xl border border-line bg-white p-5">
            <p class="text-xs font-semibold tracking-wider text-muted uppercase">Unique readers today</p>
            <p class="mt-3 font-editorial text-3xl font-semibold">{{ number_format($overview['today_unique_readers']) }}</p>
        </article>
        <article class="rounded-2xl border border-line bg-white p-5">
            <p class="text-xs font-semibold tracking-wider text-muted uppercase">Published news</p>
            <p class="mt-3 font-editorial text-3xl font-semibold">{{ number_format($overview['published_news']) }}</p>
        </article>
        <article class="rounded-2xl border border-line bg-white p-5">
            <p class="text-xs font-semibold tracking-wider text-muted uppercase">Drafts</p>
            <p class="mt-3 font-editorial text-3xl font-semibold">{{ number_format($overview['drafts']) }}</p>
        </article>
        <article class="rounded-2xl border border-line bg-white p-5">
            <p class="text-xs font-semibold tracking-wider text-muted uppercase">Pending comments</p>
            <p class="mt-3 font-editorial text-3xl font-semibold">{{ number_format($overview['pending_comments']) }}</p>
        </article>
        <article class="rounded-2xl border border-line bg-white p-5">
            <p class="text-xs font-semibold tracking-wider text-muted uppercase">Registered readers</p>
            <p class="mt-3 font-editorial text-3xl font-semibold">{{ number_format($overview['registered_readers']) }}</p>
            @if (auth('admin')->user()->hasPermission('readers.view'))
                <a class="mt-2 inline-block text-sm font-semibold text-red hover:underline" href="{{ route('admin.readers.index') }}">View reader list</a>
            @endif
        </article>
    </section>

    <section class="mt-10" aria-labelledby="reach-title">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <p class="text-xs font-bold tracking-[.15em] text-red uppercase">Audience</p>
                <h2 id="reach-title" class="mt-1 font-editorial text-3xl font-semibold">Reach and engagement</h2>
            </div>
            <p class="text-sm text-muted">Average read time: <span class="font-semibold text-ink">{{ gmdate('i:s', $averageReadTime) }}</span></p>
        </div>

        <div class="mt-5 grid gap-5 xl:grid-cols-2">
            <article class="overflow-hidden rounded-2xl border border-line bg-white">
                <div class="border-b border-line p-5">
                    <h3 class="font-editorial text-xl font-semibold">Top news by views</h3>
                    <p class="mt-1 text-xs text-muted">Views, distinct readers, and average read time.</p>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-paper text-xs text-muted uppercase">
                            <tr><th class="px-5 py-3 font-semibold">News</th><th class="px-4 py-3 font-semibold">Views</th><th class="px-4 py-3 font-semibold">Readers</th><th class="px-5 py-3 font-semibold">Read</th></tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @forelse ($byArticle as $row)
                                <tr>
                                    <td class="max-w-72 px-5 py-3"><a class="font-semibold hover:text-red" href="{{ route('news.show', $row->slug) }}">{{ $row->title }}</a></td>
                                    <td class="px-4 py-3">{{ number_format($row->views) }}</td>
                                    <td class="px-4 py-3">{{ number_format($row->unique_readers) }}</td>
                                    <td class="px-5 py-3">{{ gmdate('i:s', (int) $row->avg_read_time_seconds) }}</td>
                                </tr>
                            @empty
                                <tr><td class="px-5 py-6 text-muted" colspan="4">No reader activity in this period yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </article>

            <article class="overflow-hidden rounded-2xl border border-line bg-white">
                <div class="border-b border-line p-5">
                    <h3 class="font-editorial text-xl font-semibold">Reach by category</h3>
                    <p class="mt-1 text-xs text-muted">Views and distinct readers for each primary category.</p>
                </div>
                <div class="divide-y divide-line">
                    @forelse ($byCategory as $row)
                        <div class="flex items-center justify-between gap-4 px-5 py-3">
                            <span class="font-semibold">{{ $row->label }}</span>
                            <span class="text-right text-sm text-muted">{{ number_format($row->views) }} views · {{ number_format($row->unique_readers) }} readers</span>
                        </div>
                    @empty
                        <p class="px-5 py-6 text-sm text-muted">Category reach will appear when stories receive views.</p>
                    @endforelse
                </div>
            </article>
        </div>

        <div class="mt-5 grid gap-5 md:grid-cols-3">
            @foreach ([
                'State / region' => $byRegion,
                'Device' => $byDevice,
                'Referrer' => $byReferrer,
            ] as $title => $rows)
                <article class="rounded-2xl border border-line bg-white p-5">
                    <h3 class="font-editorial text-xl font-semibold">{{ $title }}</h3>
                    <div class="mt-4 divide-y divide-line">
                        @forelse ($rows as $row)
                            <div class="flex items-center justify-between gap-3 py-2.5 text-sm">
                                <span class="font-medium">{{ ucfirst($row->label) }}</span>
                                <span class="text-right text-muted">{{ number_format($row->views) }} · {{ number_format($row->unique_readers) }} readers</span>
                            </div>
                        @empty
                            <p class="py-4 text-sm text-muted">{{ $title === 'State / region' ? 'Unknown until a trusted proxy provides a region.' : 'No activity in this period.' }}</p>
                        @endforelse
                    </div>
                </article>
            @endforeach
        </div>

        <div class="mt-5 grid gap-5 xl:grid-cols-2">
            <article class="rounded-2xl border border-line bg-white p-5">
                <h3 class="font-editorial text-xl font-semibold">Share clicks by platform</h3>
                <div class="mt-3 divide-y divide-line">
                    @forelse ($sharesByPlatform as $row)
                        <div class="flex justify-between gap-4 py-2.5 text-sm">
                            <span class="font-medium">{{ ucfirst($row->platform) }}</span>
                            <span class="text-muted">{{ number_format($row->share_clicks) }} clicks</span>
                        </div>
                    @empty
                        <p class="py-4 text-sm text-muted">Share-link clicks will be counted here.</p>
                    @endforelse
                </div>
            </article>
            <article class="rounded-2xl border border-line bg-white p-5">
                <h3 class="font-editorial text-xl font-semibold">Most shared news</h3>
                <div class="mt-3 divide-y divide-line">
                    @forelse ($topSharedArticles as $row)
                        <a class="flex items-center justify-between gap-4 py-2.5 text-sm hover:text-red" href="{{ route('news.show', $row->slug) }}">
                            <span class="font-medium">{{ $row->title }}</span>
                            <span class="shrink-0 text-muted">{{ number_format($row->share_clicks) }} shares</span>
                        </a>
                    @empty
                        <p class="py-4 text-sm text-muted">No share clicks in this period.</p>
                    @endforelse
                </div>
            </article>
        </div>
    </section>

    <section class="mt-10 rounded-2xl border border-line bg-white" aria-labelledby="trending-title">
        <div class="border-b border-line p-5">
            <p class="text-xs font-bold tracking-[.15em] text-red uppercase">Time-decayed engagement</p>
            <h2 id="trending-title" class="mt-1 font-editorial text-2xl font-semibold">Trending news</h2>
            <p class="mt-1 text-sm text-muted">Score combines recent views, reactions, comments, and shares, with a 24-hour half-life.</p>
        </div>
        <div class="grid gap-3 p-5 sm:grid-cols-2 xl:grid-cols-4">
            @forelse ($trendingArticles as $article)
                <a class="rounded-xl border border-line p-4 transition hover:border-red" href="{{ route('news.show', $article) }}">
                    <span class="text-xs font-semibold uppercase tracking-wider text-red">{{ $article->primaryCategory?->name ?? 'News' }}</span>
                    <span class="mt-2 block font-semibold">{{ $article->title }}</span>
                    <span class="mt-3 block text-xs text-muted">Score {{ number_format((float) $article->trending_score, 2) }}</span>
                </a>
            @empty
                <p class="text-sm text-muted">Trending scores will appear after analytics aggregation runs.</p>
            @endforelse
        </div>
    </section>

    <section class="mt-10 grid gap-5 xl:grid-cols-2" aria-labelledby="seo-title">
        <article class="rounded-2xl border border-line bg-white">
            <div class="border-b border-line p-5">
                <p class="text-xs font-bold tracking-[.15em] text-red uppercase">SEO health</p>
                <h2 id="seo-title" class="mt-1 font-editorial text-2xl font-semibold">Content checks</h2>
                <div class="mt-4 grid grid-cols-2 gap-3 text-sm sm:grid-cols-4">
                    <p><span class="block text-lg font-bold">{{ number_format($seoSummary['weak_meta']) }}</span><span class="text-xs text-muted">Weak meta</span></p>
                    <p><span class="block text-lg font-bold">{{ number_format($seoSummary['missing_alt']) }}</span><span class="text-xs text-muted">Missing alt text</span></p>
                    <p><span class="block text-lg font-bold">{{ number_format($seoSummary['duplicate_titles']) }}</span><span class="text-xs text-muted">Duplicate titles</span></p>
                    <p><span class="block text-lg font-bold">{{ number_format($seoSummary['not_found']) }}</span><span class="text-xs text-muted">404 hits</span></p>
                </div>
            </div>
            <div class="grid gap-5 p-5 md:grid-cols-2">
                <div>
                    <h3 class="text-sm font-bold">Weak or missing metadata</h3>
                    <ul class="mt-2 space-y-2 text-sm">
                        @forelse ($weakMetaArticles as $article)
                            <li><a class="hover:text-red" href="{{ route('admin.articles.edit', $article) }}">{{ $article->title }}</a></li>
                        @empty
                            <li class="text-muted">No metadata issues found.</li>
                        @endforelse
                    </ul>
                </div>
                <div>
                    <h3 class="text-sm font-bold">Missing image alt text</h3>
                    <ul class="mt-2 space-y-2 text-sm">
                        @forelse ($missingAltArticles as $article)
                            <li><a class="hover:text-red" href="{{ route('admin.articles.edit', $article) }}">{{ $article->title }}</a></li>
                        @empty
                            <li class="text-muted">No missing alt text found.</li>
                        @endforelse
                    </ul>
                </div>
            </div>
            <div class="border-t border-line p-5">
                <h3 class="text-sm font-bold">Duplicate published titles</h3>
                <ul class="mt-2 flex flex-wrap gap-x-5 gap-y-2 text-sm">
                    @forelse ($duplicateTitles as $duplicate)
                        <li>{{ $duplicate->title }} <span class="text-muted">({{ $duplicate->article_count }})</span></li>
                    @empty
                        <li class="text-muted">No duplicate titles found.</li>
                    @endforelse
                </ul>
            </div>
        </article>

        <article class="rounded-2xl border border-line bg-white">
            <div class="border-b border-line p-5">
                <p class="text-xs font-bold tracking-[.15em] text-red uppercase">Broken URLs</p>
                <h2 class="mt-1 font-editorial text-2xl font-semibold">Recent 404 reports</h2>
                <p class="mt-1 text-sm text-muted">Distinct missing paths reported in the selected period.</p>
            </div>
            <div class="divide-y divide-line">
                @forelse ($notFoundLogs as $log)
                    <div class="flex items-center justify-between gap-4 px-5 py-3 text-sm">
                        <code class="break-all">{{ $log->url }}</code>
                        <span class="shrink-0 text-muted">{{ number_format($log->hit_count) }} hits</span>
                    </div>
                @empty
                    <p class="p-5 text-sm text-muted">No public 404 reports in this period.</p>
                @endforelse
            </div>
        </article>
    </section>

    <section class="mt-10 rounded-2xl border border-line bg-white" aria-labelledby="search-console-title">
        <div class="flex flex-wrap items-start justify-between gap-4 border-b border-line p-5">
            <div>
                <p class="text-xs font-bold tracking-[.15em] text-red uppercase">Optional integration</p>
                <h2 id="search-console-title" class="mt-1 font-editorial text-2xl font-semibold">Google Search Console</h2>
                <p class="mt-1 text-sm text-muted">Read-only query, click, impression, and average-position data.</p>
            </div>
            @if (! $searchConsoleConnected && auth('admin')->user()->hasPermission('settings.manage'))
                <a class="rounded-full border border-ink/20 px-4 py-2 text-sm font-semibold hover:border-red hover:text-red" href="{{ route('admin.settings.edit') }}">Configure connection</a>
            @endif
        </div>
        @if ($searchConsoleConnected)
            <div class="grid gap-4 border-b border-line p-5 sm:grid-cols-3">
                <p><span class="block text-2xl font-bold">{{ number_format((int) $searchConsoleSummary->clicks) }}</span><span class="text-xs text-muted">Clicks</span></p>
                <p><span class="block text-2xl font-bold">{{ number_format((int) $searchConsoleSummary->impressions) }}</span><span class="text-xs text-muted">Impressions</span></p>
                <p><span class="block text-2xl font-bold">{{ number_format((float) $searchConsoleSummary->average_position, 1) }}</span><span class="text-xs text-muted">Average position</span></p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-paper text-xs text-muted uppercase"><tr><th class="px-5 py-3 font-semibold">Search query</th><th class="px-4 py-3 font-semibold">Clicks</th><th class="px-4 py-3 font-semibold">Impressions</th><th class="px-5 py-3 font-semibold">Avg. position</th></tr></thead>
                    <tbody class="divide-y divide-line">
                        @forelse ($topQueries as $query)
                            <tr><td class="px-5 py-3">{{ $query->query }}</td><td class="px-4 py-3">{{ number_format($query->clicks) }}</td><td class="px-4 py-3">{{ number_format($query->impressions) }}</td><td class="px-5 py-3">{{ number_format((float) $query->average_position, 1) }}</td></tr>
                        @empty
                            <tr><td class="px-5 py-5 text-muted" colspan="4">Search Console data has not synced for this period yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @else
            <p class="p-5 text-sm text-muted">Connect a Google account with access to the Search Console property from Site settings to enable these reports.</p>
        @endif
    </section>
@endsection
