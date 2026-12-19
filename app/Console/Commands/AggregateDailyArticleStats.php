<?php

namespace App\Console\Commands;

use App\Support\DailyAnalyticsAggregator;
use Carbon\CarbonImmutable;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('analytics:aggregate-daily {date?}')]
#[Description('Aggregate privacy-preserving article analytics for one day.')]
class AggregateDailyArticleStats extends Command
{
    public function handle(DailyAnalyticsAggregator $aggregator): int
    {
        $argument = $this->argument('date');

        if ($argument === null) {
            $date = CarbonImmutable::yesterday();
        } elseif ($argument === 'today') {
            $date = CarbonImmutable::today();
        } elseif (
            ! is_string($argument)
            || preg_match('/\A\d{4}-\d{2}-\d{2}\z/', $argument) !== 1
            || ! checkdate((int) substr($argument, 5, 2), (int) substr($argument, 8, 2), (int) substr($argument, 0, 4))
        ) {
            $this->error('Provide a valid date in YYYY-MM-DD format, or use "today".');

            return self::FAILURE;
        } else {
            $date = CarbonImmutable::createFromFormat('!Y-m-d', $argument);
        }

        if ($date->isAfter(CarbonImmutable::today())) {
            $this->error('Analytics cannot be aggregated for a future date.');

            return self::FAILURE;
        }

        $count = $aggregator->aggregate($date);
        $this->info("Aggregated analytics for {$date->toDateString()} across {$count} articles.");

        return self::SUCCESS;
    }
}
