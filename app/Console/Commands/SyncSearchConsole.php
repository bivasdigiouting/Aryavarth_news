<?php

namespace App\Console\Commands;

use App\Support\GoogleSearchConsoleClient;
use App\Support\SearchConsoleSync;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('search-console:sync')]
#[Description('Synchronize read-only Google Search Console analytics.')]
class SyncSearchConsole extends Command
{
    public function handle(GoogleSearchConsoleClient $client, SearchConsoleSync $sync): int
    {
        if (! $client->isConnected()) {
            $this->info('Google Search Console is not connected; sync skipped.');

            return self::SUCCESS;
        }

        $count = $sync->sync();
        $this->info("Synchronized {$count} Search Console rows.");

        return self::SUCCESS;
    }
}
