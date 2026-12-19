<?php

namespace App\Console\Commands;

use App\Models\ArticleView;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('analytics:prune-raw-views')]
#[Description('Delete raw article-view events after the configured retention period.')]
class PruneAnalyticsEvents extends Command
{
    public function handle(): int
    {
        $retentionDays = (int) config('analytics.raw_event_retention_days', 90);
        $deleted = ArticleView::query()
            ->where('viewed_at', '<', now()->subDays($retentionDays))
            ->delete();

        $this->info("Deleted {$deleted} raw article-view events older than {$retentionDays} days.");

        return self::SUCCESS;
    }
}
