<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Comment;
use App\Models\NotFoundLog;
use App\Models\SearchConsoleStat;
use App\Models\Setting;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'period' => ['nullable', 'integer', 'in:7,30,90'],
        ]);
        $period = (int) ($validated['period'] ?? 30);
        $start = CarbonImmutable::today()->subDays($period - 1);
        $end = CarbonImmutable::now();
        $todayViews = $this->viewQuery(CarbonImmutable::today(), $end);
        $rangeViews = $this->viewQuery($start, $end);

        $overview = [
            'today_views' => (clone $todayViews)->count(),
            'today_unique_readers' => (clone $todayViews)->distinct()->count('hashed_ip'),
            'published_news' => Article::published()->count(),
            'drafts' => Article::query()->where('status', 'draft')->count(),
            'pending_comments' => Comment::query()
                ->where('is_approved', false)
                ->where('is_hidden', false)
                ->count(),
            'registered_readers' => User::query()->count(),
        ];

        $byArticle = (clone $rangeViews)
            ->join('articles', 'articles.id', '=', 'article_views.article_id')
            ->whereNull('articles.deleted_at')
            ->select('articles.id', 'articles.title', 'articles.slug')
            ->selectRaw('COUNT(*) as views, COUNT(DISTINCT article_views.hashed_ip) as unique_readers, ROUND(AVG(NULLIF(article_views.read_time_seconds, 0))) as avg_read_time_seconds')
            ->groupBy('articles.id', 'articles.title', 'articles.slug')
            ->orderByDesc('views')
            ->limit(8)
            ->get();

        $byCategory = (clone $rangeViews)
            ->join('articles', 'articles.id', '=', 'article_views.article_id')
            ->leftJoin('categories', 'categories.id', '=', 'articles.primary_category_id')
            ->whereNull('articles.deleted_at')
            ->selectRaw("COALESCE(categories.name, 'Uncategorized') as label, COUNT(*) as views, COUNT(DISTINCT article_views.hashed_ip) as unique_readers")
            ->groupBy('articles.primary_category_id', 'categories.name')
            ->orderByDesc('views')
            ->limit(8)
            ->get();

        $byRegion = $this->viewBreakdown(clone $rangeViews, 'region', includeUnknown: true);
        $byDevice = $this->viewBreakdown(clone $rangeViews, 'device_type');
        $byReferrer = $this->viewBreakdown(clone $rangeViews, 'referrer');
        $sharesByPlatform = DB::table('shares')
            ->whereBetween('created_at', [$start, $end])
            ->select('platform')
            ->selectRaw('COUNT(*) as share_clicks')
            ->groupBy('platform')
            ->orderByDesc('share_clicks')
            ->get();
        $topSharedArticles = DB::table('shares')
            ->join('articles', 'articles.id', '=', 'shares.article_id')
            ->whereBetween('shares.created_at', [$start, $end])
            ->whereNull('articles.deleted_at')
            ->select('articles.id', 'articles.title', 'articles.slug')
            ->selectRaw('COUNT(*) as share_clicks')
            ->groupBy('articles.id', 'articles.title', 'articles.slug')
            ->orderByDesc('share_clicks')
            ->limit(8)
            ->get();
        $averageReadTime = (int) ((clone $rangeViews)
            ->selectRaw('COALESCE(ROUND(AVG(NULLIF(read_time_seconds, 0))), 0) as average_read_time')
            ->value('average_read_time') ?? 0);

        $publishedArticles = Article::published();
        $weakMetaArticles = (clone $publishedArticles)
            ->where(function ($query): void {
                $query->whereNull('meta_title')
                    ->orWhere('meta_title', '')
                    ->orWhereRaw('length(meta_title) > ?', [60])
                    ->orWhereNull('meta_description')
                    ->orWhere('meta_description', '')
                    ->orWhereRaw('length(meta_description) < ?', [70])
                    ->orWhereRaw('length(meta_description) > ?', [160]);
            })
            ->orderByDesc('published_at')
            ->limit(8)
            ->get(['id', 'title', 'slug', 'meta_title', 'meta_description']);
        $missingAltArticles = (clone $publishedArticles)
            ->whereHas('featuredMedia', fn ($query) => $query->where(function ($query): void {
                $query->whereNull('alt_text')->orWhere('alt_text', '');
            }))
            ->orderByDesc('published_at')
            ->limit(8)
            ->get(['id', 'title', 'slug']);
        $duplicateTitlesQuery = DB::table('articles')
            ->where('status', 'published')
            ->whereNotNull('published_at')
            ->where('published_at', '<=', $end)
            ->whereNull('deleted_at')
            ->selectRaw('MIN(title) as title')
            ->selectRaw('COUNT(*) as article_count')
            ->groupByRaw('LOWER(TRIM(title))')
            ->havingRaw('COUNT(*) > 1');
        $duplicateTitleCount = DB::query()
            ->fromSub(clone $duplicateTitlesQuery, 'duplicate_titles')
            ->count();
        $duplicateTitles = $duplicateTitlesQuery
            ->orderByDesc('article_count')
            ->limit(8)
            ->get();
        $notFoundLogs = NotFoundLog::query()
            ->where('last_seen_at', '>=', $start)
            ->orderByDesc('hit_count')
            ->limit(8)
            ->get(['url', 'referrer', 'hit_count', 'last_seen_at']);
        $seoSummary = [
            'weak_meta' => (clone $publishedArticles)->where(function ($query): void {
                $query->whereNull('meta_title')
                    ->orWhere('meta_title', '')
                    ->orWhereRaw('length(meta_title) > ?', [60])
                    ->orWhereNull('meta_description')
                    ->orWhere('meta_description', '')
                    ->orWhereRaw('length(meta_description) < ?', [70])
                    ->orWhereRaw('length(meta_description) > ?', [160]);
            })->count(),
            'missing_alt' => (clone $publishedArticles)
                ->whereHas('featuredMedia', fn ($query) => $query->where(function ($query): void {
                    $query->whereNull('alt_text')->orWhere('alt_text', '');
                }))
                ->count(),
            'duplicate_titles' => $duplicateTitleCount,
            'not_found' => NotFoundLog::query()->where('last_seen_at', '>=', $start)->sum('hit_count'),
        ];

        $searchConsoleConnected = filled(Setting::get('search_console.refresh_token'));
        $searchConsoleSummary = SearchConsoleStat::query()
            ->whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->selectRaw('COALESCE(SUM(clicks), 0) as clicks, COALESCE(SUM(impressions), 0) as impressions, COALESCE(SUM(position * impressions) / NULLIF(SUM(impressions), 0), 0) as average_position')
            ->first();
        $topQueries = SearchConsoleStat::query()
            ->whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->select('query')
            ->selectRaw('SUM(clicks) as clicks, SUM(impressions) as impressions, COALESCE(SUM(position * impressions) / NULLIF(SUM(impressions), 0), 0) as average_position')
            ->groupBy('query')
            ->orderByDesc('clicks')
            ->limit(8)
            ->get();
        $trendingArticles = Article::trending()
            ->with('primaryCategory')
            ->limit(8)
            ->get(['id', 'title', 'slug', 'primary_category_id', 'trending_score']);

        return view('admin.dashboard', compact(
            'averageReadTime',
            'byArticle',
            'byCategory',
            'byDevice',
            'byReferrer',
            'byRegion',
            'duplicateTitles',
            'notFoundLogs',
            'overview',
            'period',
            'searchConsoleConnected',
            'searchConsoleSummary',
            'seoSummary',
            'sharesByPlatform',
            'start',
            'topQueries',
            'topSharedArticles',
            'trendingArticles',
            'weakMetaArticles',
            'missingAltArticles',
        ));
    }

    private function viewQuery(CarbonImmutable $start, CarbonImmutable $end): QueryBuilder
    {
        return DB::table('article_views')
            ->where('is_bot', false)
            ->whereBetween('viewed_at', [$start, $end]);
    }

    /**
     * @return Collection<int, object>
     */
    private function viewBreakdown(QueryBuilder $query, string $column, bool $includeUnknown = false): Collection
    {
        if (! in_array($column, ['region', 'device_type', 'referrer'], true)) {
            throw new \InvalidArgumentException('Unsupported analytics breakdown.');
        }

        if (! $includeUnknown) {
            $query->whereNotNull($column);
        }

        return $query
            ->selectRaw(($includeUnknown ? "COALESCE({$column}, 'Unknown')" : $column).' as label')
            ->selectRaw('COUNT(*) as views, COUNT(DISTINCT hashed_ip) as unique_readers')
            ->groupBy($column)
            ->orderByDesc('views')
            ->limit(8)
            ->get();
    }
}
