<?php

namespace App\Support;

use App\Models\ArticleDailyStat;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DailyAnalyticsAggregator
{
    public function aggregate(CarbonImmutable $date): int
    {
        $start = $date->startOfDay();
        $end = $date->endOfDay();
        $views = DB::table('article_views')
            ->whereBetween('viewed_at', [$start, $end])
            ->where('is_bot', false);
        $totals = (clone $views)
            ->selectRaw('article_id, COUNT(*) as views, COUNT(DISTINCT hashed_ip) as unique_views, AVG(NULLIF(read_time_seconds, 0)) as average_read_time')
            ->groupBy('article_id')
            ->get()
            ->keyBy('article_id');
        $referrers = $this->breakdown(clone $views, 'referrer');
        $devices = $this->breakdown(clone $views, 'device_type');
        $states = $this->breakdown(clone $views, 'region');
        $countries = $this->breakdown(clone $views, 'country_code');
        $reactions = $this->counts('reactions', $start, $end);
        $comments = $this->counts('comments', $start, $end, function ($query): void {
            $query->where('is_approved', true)
                ->where('is_hidden', false)
                ->whereNull('deleted_at');
        });
        $shares = $this->counts('shares', $start, $end);
        $articleIds = collect([
            $totals->keys(),
            $reactions->keys(),
            $comments->keys(),
            $shares->keys(),
            ArticleDailyStat::query()->whereDate('date', $date)->pluck('article_id'),
        ])->flatten()->unique()->values();

        $rows = $articleIds->map(function (int $articleId) use (
            $date,
            $totals,
            $referrers,
            $devices,
            $states,
            $countries,
            $reactions,
            $comments,
            $shares,
        ): array {
            $dailyTotals = $totals->get($articleId);

            return [
                'article_id' => $articleId,
                'date' => $date->toDateString(),
                'views' => (int) ($dailyTotals->views ?? 0),
                'unique_views' => (int) ($dailyTotals->unique_views ?? 0),
                'reactions' => (int) ($reactions->get($articleId) ?? 0),
                'comments' => (int) ($comments->get($articleId) ?? 0),
                'shares' => (int) ($shares->get($articleId) ?? 0),
                'avg_read_time_seconds' => (int) round((float) ($dailyTotals->average_read_time ?? 0)),
                'referrer_breakdown' => json_encode($referrers[$articleId] ?? []),
                'device_breakdown' => json_encode($devices[$articleId] ?? []),
                'country_breakdown' => json_encode($countries[$articleId] ?? []),
                'state_breakdown' => json_encode($states[$articleId] ?? []),
                'created_at' => now(),
                'updated_at' => now(),
            ];
        })->all();

        if ($rows !== []) {
            ArticleDailyStat::query()->upsert(
                $rows,
                ['article_id', 'date'],
                [
                    'views',
                    'unique_views',
                    'reactions',
                    'comments',
                    'shares',
                    'avg_read_time_seconds',
                    'referrer_breakdown',
                    'device_breakdown',
                    'country_breakdown',
                    'state_breakdown',
                    'updated_at',
                ],
            );
        }

        return count($rows);
    }

    /**
     * @return array<int, array<string, int>>
     */
    private function breakdown(object $query, string $column): array
    {
        if (! in_array($column, ['referrer', 'device_type', 'region', 'country_code'], true)) {
            throw new \InvalidArgumentException('Unsupported analytics breakdown.');
        }

        return $query
            ->whereNotNull($column)
            ->select('article_id', $column)
            ->selectRaw('COUNT(*) as count')
            ->groupBy('article_id', $column)
            ->get()
            ->groupBy('article_id')
            ->map(fn ($rows): array => $rows->mapWithKeys(
                fn ($row): array => [(string) $row->{$column} => (int) $row->count],
            )->all())
            ->all();
    }

    /**
     * @param  callable(object): void|null  $constraint
     * @return Collection<int, int>
     */
    private function counts(string $table, CarbonImmutable $start, CarbonImmutable $end, ?callable $constraint = null)
    {
        $query = DB::table($table)->whereBetween('created_at', [$start, $end]);

        if ($constraint !== null) {
            $constraint($query);
        }

        return $query
            ->selectRaw('article_id, COUNT(*) as count')
            ->groupBy('article_id')
            ->pluck('count', 'article_id');
    }
}
