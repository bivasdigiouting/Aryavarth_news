<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class GoogleSearchConsoleClient
{
    private const AUTHORIZATION_ENDPOINT = 'https://accounts.google.com/o/oauth2/v2/auth';

    private const TOKEN_ENDPOINT = 'https://oauth2.googleapis.com/token';

    private const SEARCH_ANALYTICS_ENDPOINT = 'https://www.googleapis.com/webmasters/v3/sites/';

    public function isConfigured(): bool
    {
        return filled(Setting::get('search_console.client_id'))
            && filled(Setting::get('search_console.client_secret'))
            && filled(Setting::get('search_console.property'));
    }

    public function isConnected(): bool
    {
        return $this->isConfigured() && filled(Setting::get('search_console.refresh_token'));
    }

    public function authorizationUrl(string $state): string
    {
        return self::AUTHORIZATION_ENDPOINT.'?'.http_build_query([
            'client_id' => $this->requiredSetting('search_console.client_id'),
            'redirect_uri' => route('admin.search-console.callback'),
            'response_type' => 'code',
            'scope' => 'https://www.googleapis.com/auth/webmasters.readonly',
            'access_type' => 'offline',
            'prompt' => 'consent',
            'state' => $state,
        ], '', '&', PHP_QUERY_RFC3986);
    }

    /**
     * @return array{access_token: string, refresh_token: ?string}
     */
    public function exchangeAuthorizationCode(string $code): array
    {
        $response = Http::asForm()
            ->acceptJson()
            ->connectTimeout(5)
            ->timeout(15)
            ->post(self::TOKEN_ENDPOINT, [
                'code' => $code,
                'client_id' => $this->requiredSetting('search_console.client_id'),
                'client_secret' => $this->requiredSetting('search_console.client_secret'),
                'redirect_uri' => route('admin.search-console.callback'),
                'grant_type' => 'authorization_code',
            ])
            ->throw()
            ->json();

        if (! is_array($response) || ! is_string($response['access_token'] ?? null)) {
            throw new RuntimeException('Google returned an invalid Search Console authorization response.');
        }

        return [
            'access_token' => $response['access_token'],
            'refresh_token' => is_string($response['refresh_token'] ?? null)
                ? $response['refresh_token']
                : null,
        ];
    }

    public function accessToken(): string
    {
        $response = Http::asForm()
            ->acceptJson()
            ->connectTimeout(5)
            ->timeout(15)
            ->post(self::TOKEN_ENDPOINT, [
                'client_id' => $this->requiredSetting('search_console.client_id'),
                'client_secret' => $this->requiredSetting('search_console.client_secret'),
                'refresh_token' => $this->requiredSetting('search_console.refresh_token'),
                'grant_type' => 'refresh_token',
            ])
            ->throw()
            ->json();

        if (! is_array($response) || ! is_string($response['access_token'] ?? null)) {
            throw new RuntimeException('Google returned an invalid Search Console access token.');
        }

        return $response['access_token'];
    }

    /**
     * @param  array<string, mixed>  $parameters
     * @return array<string, mixed>
     */
    public function query(string $accessToken, array $parameters): array
    {
        $property = rawurlencode($this->requiredSetting('search_console.property'));
        $response = Http::acceptJson()
            ->withToken($accessToken)
            ->connectTimeout(5)
            ->timeout(20)
            ->post(self::SEARCH_ANALYTICS_ENDPOINT.$property.'/searchAnalytics/query', $parameters)
            ->throw()
            ->json();

        if (! is_array($response)) {
            throw new RuntimeException('Google returned an invalid Search Console analytics response.');
        }

        return $response;
    }

    private function requiredSetting(string $key): string
    {
        $value = Setting::get($key);

        if (! is_string($value) || trim($value) === '') {
            throw new RuntimeException('Complete the Google Search Console configuration before connecting.');
        }

        return $value;
    }
}
