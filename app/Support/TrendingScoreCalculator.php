<?php

namespace App\Support;

use App\Models\ArticleDailyStat;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class TrendingScoreCalculator
{
    public function recalculate(): int
    {
        $now = CarbonImmutable::now();
        $startDate = $now->subDays(6)->toDateString();
        $dailyStats = ArticleDailyStat::query()
            ->whereDate('date', '>=', $startDate)
            ->get(['article_id', 'date', 'views', 'reactions', 'comments', 'shares']);
        $scores = [];

        foreach ($dailyStats as $stat) {
            $dateEnd = CarbonImmutable::parse($stat->date)->endOfDay();
            $ageInHours = max(0, ($now->getTimestamp() - $dateEnd->getTimestamp()) / 3600);
            $decay = exp(-0.69314718056 * $ageInHours / 24);
            $engagement = $stat->views
                + ($stat->reactions * 3)
                + ($stat->comments * 4)
                + ($stat->shares * 2);

            $scores[$stat->article_id] = ($scores[$stat->article_id] ?? 0) + ($engagement * $decay);
        }

        DB::table('articles')->update(['trending_score' => 0]);

        foreach (array_chunk($scores, 500, true) as $scoreChunk) {
            $cases = [];
            $bindings = [];
            $ids = [];

            foreach ($scoreChunk as $articleId => $score) {
                $cases[] = 'WHEN ? THEN ?';
                $bindings[] = $articleId;
                $bindings[] = number_format($score, 4, '.', '');
                $ids[] = $articleId;
            }

            $idPlaceholders = implode(', ', array_fill(0, count($ids), '?'));
            $bindings = [...$bindings, ...$ids];

            DB::update(
                'UPDATE articles SET trending_score = CASE id '.implode(' ', $cases).' ELSE 0 END WHERE id IN ('.$idPlaceholders.')',
                $bindings,
            );
        }

        return count($scores);
    }
}
