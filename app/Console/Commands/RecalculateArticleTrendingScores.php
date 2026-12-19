<?php

namespace App\Console\Commands;

use App\Support\TrendingScoreCalculator;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('analytics:recalculate-trending')]
#[Description('Recalculate article trending scores using recent engagement and time decay.')]
class RecalculateArticleTrendingScores extends Command
{
    public function handle(TrendingScoreCalculator $calculator): int
    {
        $count = $calculator->recalculate();
        $this->info("Recalculated trending scores for {$count} articles.");

        return self::SUCCESS;
    }
}
