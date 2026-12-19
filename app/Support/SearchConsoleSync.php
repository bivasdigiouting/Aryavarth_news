<?php

namespace App\Support;

use App\Models\Article;
use App\Models\SearchConsoleStat;
use App\Models\Setting;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class SearchConsoleSync
{
    private const ROW_LIMIT = 25000;

    private const MAX_ROWS = 100000;

    public function __construct(private GoogleSearchConsoleClient $client) {}

    public function sync(): int
    {
        if (! $this->client->isConnected()) {
            throw new RuntimeException('Connect Google Search Console before syncing search data.');
        }

        $accessToken = $this->client->accessToken();
        $endDate = CarbonImmutable::now('America/Los_Angeles')->subDays(3)->toDateString();
        $startDate = CarbonImmutable::parse($endDate)->subDays(29)->toDateString();
        $apiRows = [];
        $startRow = 0;

        do {
            $response = $this->client->query($accessToken, [
                'startDate' => $startDate,
                'endDate' => $endDate,
                'dimensions' => ['date', 'query', 'page'],
                'type' => 'web',
                'rowLimit' => self::ROW_LIMIT,
                'startRow' => $startRow,
            ]);
            $pageRows = $response['rows'] ?? [];

            if (! is_array($pageRows)) {
                throw new RuntimeException('Google returned malformed Search Console rows.');
            }

            if ($startRow >= self::MAX_ROWS && $pageRows !== []) {
                throw new RuntimeException('Search Console returned more than 100,000 rows; narrow the sync range before retrying.');
            }

            foreach ($pageRows as $pageRow) {
                $apiRows[] = $pageRow;
            }

            $startRow += self::ROW_LIMIT;
        } while (count($pageRows) === self::ROW_LIMIT && $startRow <= self::MAX_ROWS);

        $rows = $this->makeRows($apiRows);
        $timestamp = now();

        DB::transaction(function () use ($rows, $startDate, $endDate, $timestamp): void {
            SearchConsoleStat::query()
                ->whereBetween('date', [$startDate, $endDate])
                ->delete();

            foreach (array_chunk($rows, 1000) as $chunk) {
                DB::table('search_console_stats')->insert(array_map(
                    fn (array $row): array => [...$row, 'created_at' => $timestamp, 'updated_at' => $timestamp],
                    $chunk,
                ));
            }
        });

        Setting::set('search_console.last_synced_at', $timestamp->toIso8601String(), 'search_console');

        return count($rows);
    }

    /**
     * @param  array<int, mixed>  $apiRows
     * @return array<int, array{article_id: ?int, query: string, page_url: string, clicks: int, impressions: int, ctr: float, position: float, date: string}>
     */
    private function makeRows(array $apiRows): array
    {
        $normalized = [];
        $slugs = [];

        foreach ($apiRows as $row) {
            if (! is_array($row) || ! is_array($row['keys'] ?? null) || count($row['keys']) < 3) {
                throw new RuntimeException('Google returned a malformed Search Console row.');
            }

            [$date, $query, $pageUrl] = $row['keys'];

            if (! is_string($date) || ! is_string($query) || ! is_string($pageUrl)) {
                throw new RuntimeException('Google returned invalid Search Console dimensions.');
            }

            $parsedDate = CarbonImmutable::createFromFormat('!Y-m-d', $date);

            if (! $parsedDate || mb_strlen($query) > 255 || mb_strlen($pageUrl) > 255) {
                throw new RuntimeException('Search Console returned a date, query, or page URL outside the supported format.');
            }

            foreach (['clicks', 'impressions', 'ctr', 'position'] as $metric) {
                if (! is_numeric($row[$metric] ?? null)) {
                    throw new RuntimeException('Google returned an invalid Search Console metric.');
                }
            }

            $path = parse_url($pageUrl, PHP_URL_PATH);
            $slug = is_string($path) && preg_match('~^/news/([^/]+)/?$~', $path, $matches) === 1
                ? rawurldecode($matches[1])
                : null;

            if ($slug !== null) {
                $slugs[] = $slug;
            }

            $normalized[] = [
                'slug' => $slug,
                'article_id' => null,
                'query' => $query,
                'page_url' => $pageUrl,
                'clicks' => (int) $row['clicks'],
                'impressions' => (int) $row['impressions'],
                'ctr' => (float) $row['ctr'],
                'position' => (float) $row['position'],
                'date' => $parsedDate->toDateString(),
            ];
        }

        $articleIdsBySlug = Article::query()
            ->whereIn('slug', array_values(array_unique($slugs)))
            ->pluck('id', 'slug');

        return array_map(function (array $row) use ($articleIdsBySlug): array {
            $slug = $row['slug'];
            unset($row['slug']);
            $row['article_id'] = is_string($slug) && isset($articleIdsBySlug[$slug])
                ? (int) $articleIdsBySlug[$slug]
                : null;

            return $row;
        }, $normalized);
    }
}
