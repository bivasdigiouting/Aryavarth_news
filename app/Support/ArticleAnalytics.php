<?php

namespace App\Support;

use App\Models\Article;
use App\Models\ArticleView;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ArticleAnalytics
{
    /**
     * @return array{view_id: int, signature: string}|null
     */
    public function recordView(Article $article, Request $request): ?array
    {
        $userAgent = (string) $request->userAgent();

        if ($this->isBot($userAgent)) {
            return null;
        }

        $hashedIp = $this->hashIp($request->ip());
        $hasViewedBefore = ArticleView::query()
            ->where('article_id', $article->getKey())
            ->where('hashed_ip', $hashedIp)
            ->exists();
        $view = ArticleView::query()->create([
            'article_id' => $article->getKey(),
            'hashed_ip' => $hashedIp,
            'user_agent_hash' => $this->hashUserAgent($userAgent),
            'referrer' => $this->referrerCategory($request),
            'device_type' => $this->deviceType($userAgent),
            'region' => $this->trustedRegion($request),
            'read_time_seconds' => 0,
            'is_bot' => false,
            'viewed_at' => now(),
        ]);

        $article->increment('view_count');

        if (! $hasViewedBefore) {
            $article->increment('unique_view_count');
        }

        return [
            'view_id' => (int) $view->getKey(),
            'signature' => $this->readTimeSignature($article, $view, $hashedIp),
        ];
    }

    public function recordReadTime(
        Article $article,
        Request $request,
        int $viewId,
        string $signature,
        int $seconds,
    ): bool {
        if ($this->isBot((string) $request->userAgent())) {
            return false;
        }

        $hashedIp = $this->hashIp($request->ip());
        $expectedSignature = hash_hmac(
            'sha256',
            $article->getKey().'|'.$viewId.'|'.$hashedIp,
            (string) config('app.key'),
        );

        if (! hash_equals($expectedSignature, $signature)) {
            return false;
        }

        $view = ArticleView::query()
            ->whereKey($viewId)
            ->where('article_id', $article->getKey())
            ->where('hashed_ip', $hashedIp)
            ->where('viewed_at', '>=', now()->subHours(6))
            ->first();

        if (! $view) {
            return false;
        }

        $view->read_time_seconds = max(
            (int) $view->read_time_seconds,
            min($seconds, 1800),
        );
        $view->save();

        return true;
    }

    public function hashIp(?string $ip): string
    {
        return hash_hmac('sha256', $ip ?? 'unknown', (string) config('app.key'));
    }

    public function hashUserAgent(?string $userAgent): ?string
    {
        return filled($userAgent)
            ? hash_hmac('sha256', (string) $userAgent, (string) config('app.key'))
            : null;
    }

    public function isBot(string $userAgent): bool
    {
        return preg_match('/bot|crawler|spider|slurp|preview|headless|curl|wget/i', $userAgent) === 1;
    }

    public function referrerCategory(Request $request): string
    {
        $referer = (string) $request->headers->get('referer', '');
        $host = strtolower((string) parse_url($referer, PHP_URL_HOST));
        $siteHost = strtolower((string) parse_url((string) config('app.url'), PHP_URL_HOST));

        if ($host === '' || ($siteHost !== '' && $host === $siteHost)) {
            return 'direct';
        }

        if (preg_match('/google|bing|yahoo|duckduckgo|baidu|yandex|brave/i', $host) === 1) {
            return 'search';
        }

        if (preg_match('/facebook|instagram|x\.com|twitter|reddit|linkedin|tiktok|youtube|whatsapp|threads/i', $host) === 1) {
            return 'social';
        }

        return 'referral';
    }

    private function deviceType(string $userAgent): string
    {
        if (preg_match('/ipad|tablet|kindle|silk/i', $userAgent) === 1) {
            return 'tablet';
        }

        if (preg_match('/mobile|iphone|ipod|android/i', $userAgent) === 1) {
            return 'mobile';
        }

        return 'desktop';
    }

    private function trustedRegion(Request $request): ?string
    {
        if (! $request->isFromTrustedProxy()) {
            return null;
        }

        $header = config('analytics.trusted_region_header');
        $region = is_string($header) && $header !== ''
            ? $request->headers->get($header)
            : null;

        if (! is_string($region)) {
            return null;
        }

        $region = Str::squish(preg_replace('/[\x00-\x1F\x7F]/u', '', $region) ?? '');

        return $region !== '' && Str::length($region) <= 100 ? $region : null;
    }

    private function readTimeSignature(Article $article, ArticleView $view, string $hashedIp): string
    {
        return hash_hmac(
            'sha256',
            $article->getKey().'|'.$view->getKey().'|'.$hashedIp,
            (string) config('app.key'),
        );
    }
}
