<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Article;
use App\Models\Category;
use App\Models\Role;
use App\Models\Setting;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SearchConsoleIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_search_console_oauth_checks_state_and_encrypts_refresh_token(): void
    {
        $admin = $this->adminWithRole('super-admin');
        $this->configureSearchConsole();
        Http::preventStrayRequests();
        Http::fake([
            'oauth2.googleapis.com/token' => Http::response([
                'access_token' => 'short-lived-access-token',
                'refresh_token' => 'long-lived-refresh-token',
                'expires_in' => 3600,
            ]),
        ]);

        $connectResponse = $this->actingAs($admin, 'admin')
            ->get(route('admin.search-console.connect'));
        $connectResponse->assertRedirect();
        parse_str((string) parse_url($connectResponse->headers->get('Location'), PHP_URL_QUERY), $authorization);

        $this->assertSame('https://www.googleapis.com/auth/webmasters.readonly', $authorization['scope']);
        $this->assertSame('offline', $authorization['access_type']);
        $this->assertSame(route('admin.search-console.callback'), $authorization['redirect_uri']);

        $this->get(route('admin.search-console.callback', [
            'state' => $authorization['state'],
            'code' => 'one-time-code',
        ]))
            ->assertRedirect(route('admin.settings.edit'))
            ->assertSessionHas('status', 'Google Search Console connected.');

        $refreshToken = Setting::query()->where('key', 'search_console.refresh_token')->firstOrFail();
        $this->assertSame('long-lived-refresh-token', Setting::get('search_console.refresh_token'));
        $this->assertNotSame('long-lived-refresh-token', $refreshToken->getRawOriginal('value'));
        $this->assertArrayNotHasKey('value', $refreshToken->toArray());

        Http::assertSent(fn (ClientRequest $request): bool => $request->url() === 'https://oauth2.googleapis.com/token');
    }

    public function test_search_console_sync_saves_query_metrics_and_matches_news_articles(): void
    {
        $this->configureSearchConsole();
        Setting::set('search_console.refresh_token', 'stored-refresh-token', 'search_console', 'encrypted');
        $article = $this->createArticle();
        $date = Carbon::now('America/Los_Angeles')->subDays(3)->toDateString();

        Http::preventStrayRequests();
        Http::fake([
            'oauth2.googleapis.com/token' => Http::response([
                'access_token' => 'temporary-access-token',
                'expires_in' => 3600,
            ]),
            'www.googleapis.com/webmasters/v3/sites/*/searchAnalytics/query' => Http::response([
                'rows' => [[
                    'keys' => [$date, 'local news', route('news.show', $article)],
                    'clicks' => 8,
                    'impressions' => 120,
                    'ctr' => 0.0667,
                    'position' => 4.25,
                ]],
            ]),
        ]);

        $this->artisan('search-console:sync')->assertSuccessful();

        $this->assertDatabaseHas('search_console_stats', [
            'article_id' => $article->id,
            'query' => 'local news',
            'clicks' => 8,
            'impressions' => 120,
            'date' => $date,
        ]);
        $this->assertNotNull(Setting::get('search_console.last_synced_at'));

        Http::assertSent(fn (ClientRequest $request): bool => str_contains($request->url(), '/searchAnalytics/query')
            && $request->method() === 'POST');
    }

    public function test_oauth_callback_rejects_a_mismatched_state_without_network_access(): void
    {
        $admin = $this->adminWithRole('super-admin');
        Http::preventStrayRequests();

        $this->actingAs($admin, 'admin')
            ->get(route('admin.search-console.callback', [
                'state' => 'attacker-controlled-state',
                'code' => 'unexpected-code',
            ]))
            ->assertForbidden();

        $this->assertDatabaseCount('settings', 0);
    }

    private function adminWithRole(string $roleSlug): Admin
    {
        $this->seed(RoleSeeder::class);
        $admin = Admin::factory()->create();
        $admin->roles()->attach(Role::query()->where('slug', $roleSlug)->firstOrFail());

        return $admin;
    }

    private function configureSearchConsole(): void
    {
        Setting::set('search_console.client_id', 'test-client-id', 'search_console');
        Setting::set('search_console.client_secret', 'test-client-secret', 'search_console', 'encrypted');
        Setting::set('search_console.property', 'sc-domain:example.com', 'search_console');
    }

    private function createArticle(): Article
    {
        $admin = Admin::factory()->create();
        $category = Category::query()->create([
            'name' => 'Search Console',
            'slug' => 'search-console',
            'is_active' => true,
        ]);

        return Article::query()->create([
            'title' => 'Search Console test headline',
            'slug' => 'search-console-test-headline',
            'summary' => 'A search result for this story.',
            'body' => 'The complete story.',
            'language' => 'en',
            'status' => 'published',
            'primary_category_id' => $category->id,
            'author_id' => $admin->id,
            'published_at' => now()->subMinute(),
        ]);
    }
}
