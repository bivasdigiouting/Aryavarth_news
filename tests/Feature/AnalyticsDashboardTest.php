<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Article;
use App\Models\ArticleDailyStat;
use App\Models\ArticleView;
use App\Models\Category;
use App\Models\Comment;
use App\Models\Media;
use App\Models\NotFoundLog;
use App\Models\Reaction;
use App\Models\Role;
use App\Models\Share;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class AnalyticsDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_published_story_records_hashed_views_and_accepts_signed_read_time(): void
    {
        $article = $this->createArticle();
        $userAgent = 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) Mobile';

        $response = $this->withHeaders([
            'User-Agent' => $userAgent,
            'Referer' => 'https://www.google.com/search?q=private+search',
            'X-Geo-Region' => 'Untrusted Spoofed Region',
        ])->get(route('news.show', $article));

        $response->assertOk()->assertSee($article->title);
        $view = ArticleView::query()->firstOrFail();
        $hashedIp = hash_hmac('sha256', '127.0.0.1', (string) config('app.key'));

        $this->assertSame($hashedIp, $view->hashed_ip);
        $this->assertNotSame('127.0.0.1', $view->hashed_ip);
        $this->assertNotSame($userAgent, $view->user_agent_hash);
        $this->assertSame('search', $view->referrer);
        $this->assertSame('mobile', $view->device_type);
        $this->assertNull($view->region);
        $this->assertSame(1, $article->fresh()->view_count);
        $this->assertSame(1, $article->fresh()->unique_view_count);

        $signature = hash_hmac(
            'sha256',
            $article->id.'|'.$view->id.'|'.$hashedIp,
            (string) config('app.key'),
        );

        $this->post(route('news.read-time', $article), [
            'view_id' => $view->id,
            'signature' => $signature,
            'seconds' => 45,
        ])->assertStatus(204);

        $this->assertSame(45, $view->fresh()->read_time_seconds);

        $this->post(route('news.read-time', $article), [
            'view_id' => $view->id,
            'signature' => str_repeat('0', 64),
            'seconds' => 90,
        ])->assertNotFound();

        $this->assertSame(45, $view->fresh()->read_time_seconds);
    }

    public function test_bot_requests_are_excluded_from_article_analytics(): void
    {
        $article = $this->createArticle();

        $this->withHeaders(['User-Agent' => 'Googlebot/2.1'])
            ->get(route('news.show', $article))
            ->assertOk();

        $this->assertDatabaseCount('article_views', 0);
        $this->assertSame(0, $article->fresh()->view_count);
    }

    public function test_daily_aggregation_and_trending_score_include_recent_engagement(): void
    {
        $this->travelTo(now()->startOfDay()->addHours(12));
        $article = $this->createArticle();
        $reader = User::factory()->create();

        foreach ([
            ['hashed_ip' => 'reader-a', 'referrer' => 'search', 'device_type' => 'mobile'],
            ['hashed_ip' => 'reader-a', 'referrer' => 'social', 'device_type' => 'desktop'],
        ] as $event) {
            ArticleView::query()->create([
                'article_id' => $article->id,
                ...$event,
                'user_agent_hash' => hash('sha256', $event['device_type']),
                'region' => 'Maharashtra',
                'read_time_seconds' => 20,
                'is_bot' => false,
                'viewed_at' => now()->subMinutes(10),
            ]);
        }

        Reaction::query()->create([
            'article_id' => $article->id,
            'user_id' => $reader->id,
            'type' => 'love',
        ]);
        Comment::query()->create([
            'article_id' => $article->id,
            'user_id' => $reader->id,
            'content' => 'Helpful reporting.',
            'is_approved' => true,
            'is_hidden' => false,
        ]);
        Share::query()->create([
            'article_id' => $article->id,
            'platform' => 'whatsapp',
        ]);

        $this->artisan('analytics:aggregate-daily', ['date' => 'today'])
            ->assertSuccessful();

        $dailyStat = ArticleDailyStat::query()
            ->where('article_id', $article->id)
            ->whereDate('date', today())
            ->firstOrFail();

        $this->assertSame(2, $dailyStat->views);
        $this->assertSame(1, $dailyStat->unique_views);
        $this->assertSame(20, $dailyStat->avg_read_time_seconds);
        $this->assertSame(['search' => 1, 'social' => 1], $dailyStat->referrer_breakdown);
        $this->assertSame(['Maharashtra' => 2], $dailyStat->state_breakdown);
        $this->assertSame(1, $dailyStat->comments);
        $this->assertSame(1, $dailyStat->reactions);
        $this->assertSame(1, $dailyStat->shares);

        $this->artisan('analytics:recalculate-trending')
            ->assertSuccessful();

        $this->assertSame('11.0000', $article->fresh()->trending_score);
    }

    public function test_admin_dashboard_shows_reach_seo_and_reader_overview(): void
    {
        $admin = $this->adminWithRole('super-admin');
        $article = $this->createArticle();
        User::factory()->create(['name' => 'Registered Reader']);
        ArticleView::query()->create([
            'article_id' => $article->id,
            'hashed_ip' => 'hashed-reader',
            'user_agent_hash' => hash('sha256', 'desktop'),
            'referrer' => 'direct',
            'device_type' => 'desktop',
            'read_time_seconds' => 75,
            'is_bot' => false,
            'viewed_at' => now(),
        ]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Views today')
            ->assertSee('Unique readers today')
            ->assertSee('Registered readers')
            ->assertSee('Reach and engagement')
            ->assertSee('Top news by views')
            ->assertSee('State / region')
            ->assertSee('Share clicks by platform')
            ->assertSee('Trending news')
            ->assertSee('Content checks')
            ->assertSee('Google Search Console')
            ->assertSee($article->title);
    }

    public function test_dashboard_counts_weak_meta_missing_alt_and_case_insensitive_duplicate_titles(): void
    {
        $admin = $this->adminWithRole('super-admin');
        $this->createArticle();
        $author = Admin::factory()->create();
        $category = Category::query()->create([
            'name' => 'SEO',
            'slug' => 'seo',
            'is_active' => true,
        ]);
        $media = Media::query()->create([
            'uuid' => (string) Str::uuid(),
            'original_filename' => 'seo-image.webp',
            'disk' => 'local',
            'path' => 'news/seo-image.webp',
            'mime_type' => 'image/webp',
            'file_size' => 100,
            'alt_text' => null,
        ]);
        $article = Article::query()->create([
            'title' => ' analytics test headline ',
            'slug' => 'analytics-test-headline-copy',
            'summary' => 'SEO test story.',
            'body' => 'SEO test body.',
            'language' => 'en',
            'status' => 'published',
            'primary_category_id' => $category->id,
            'author_id' => $author->id,
            'featured_media_id' => $media->id,
            'published_at' => now()->subMinute(),
        ]);

        $response = $this->actingAs($admin, 'admin')->get(route('admin.dashboard'));

        $response->assertOk()->assertViewHas('seoSummary', function (array $seoSummary): bool {
            return $seoSummary['weak_meta'] === 1
                && $seoSummary['missing_alt'] === 1
                && $seoSummary['duplicate_titles'] === 1;
        });
    }

    public function test_editor_can_search_reader_list_but_author_cannot_access_it(): void
    {
        $editor = $this->adminWithRole('editor');
        User::factory()->create([
            'name' => 'Amara Reader',
            'email' => 'amara@example.test',
        ]);
        User::factory()->create([
            'name' => 'Other Reader',
            'email' => 'other@example.test',
        ]);

        $this->actingAs($editor, 'admin')
            ->get(route('admin.readers.index', ['search' => 'Amara']))
            ->assertOk()
            ->assertSee('Amara Reader')
            ->assertSee('amara@example.test')
            ->assertDontSee('Other Reader');

        $author = $this->adminWithRole('author');

        $this->actingAs($author, 'admin')
            ->get(route('admin.readers.index'))
            ->assertForbidden();
    }

    public function test_public_404_requests_are_logged_with_hashed_identifiers(): void
    {
        $this->get('/missing-public-story?secret=do-not-store')
            ->assertNotFound();

        $log = NotFoundLog::query()->firstOrFail();

        $this->assertSame('missing-public-story', $log->url);
        $this->assertSame(hash_hmac('sha256', '127.0.0.1', (string) config('app.key')), $log->hashed_ip);
        $this->assertNotSame('127.0.0.1', $log->hashed_ip);
        $this->assertSame('direct', $log->referrer);

        $article = $this->createArticle();
        $article->update(['status' => 'draft', 'published_at' => null]);

        $this->get(route('news.show', $article))->assertNotFound();
        $this->assertDatabaseHas('not_found_logs', [
            'url' => 'news/'.$article->slug,
        ]);
    }

    public function test_raw_article_views_are_pruned_after_the_retention_window(): void
    {
        $article = $this->createArticle();

        foreach ([
            ['hashed_ip' => 'expired-reader', 'viewed_at' => now()->subDays(100)],
            ['hashed_ip' => 'recent-reader', 'viewed_at' => now()->subDays(10)],
        ] as $event) {
            ArticleView::query()->create([
                'article_id' => $article->id,
                ...$event,
                'user_agent_hash' => hash('sha256', 'test-agent'),
                'referrer' => 'direct',
                'device_type' => 'desktop',
                'is_bot' => false,
            ]);
        }

        $this->artisan('analytics:prune-raw-views')->assertSuccessful();

        $this->assertDatabaseCount('article_views', 1);
        $this->assertDatabaseHas('article_views', ['hashed_ip' => 'recent-reader']);
    }

    public function test_share_link_redirect_records_the_platform_click(): void
    {
        $article = $this->createArticle();

        $response = $this->get(route('news.share', [$article, 'whatsapp']));
        $this->assertStringStartsWith(
            'https://api.whatsapp.com/send?text=',
            (string) $response->headers->get('Location'),
        );

        $this->assertDatabaseHas('shares', [
            'article_id' => $article->id,
            'platform' => 'whatsapp',
        ]);
        $this->assertSame(1, $article->fresh()->share_count);
    }

    private function adminWithRole(string $roleSlug): Admin
    {
        $this->seed(RoleSeeder::class);
        $admin = Admin::factory()->create();
        $admin->roles()->attach(Role::query()->where('slug', $roleSlug)->firstOrFail());

        return $admin;
    }

    private function createArticle(): Article
    {
        $admin = Admin::factory()->create();
        $category = Category::query()->create([
            'name' => 'India',
            'slug' => 'india',
            'is_active' => true,
        ]);

        return Article::query()->create([
            'title' => 'Analytics test headline',
            'slug' => 'analytics-test-headline',
            'summary' => 'A useful news summary for readers.',
            'body' => 'The complete story.',
            'language' => 'en',
            'status' => 'published',
            'primary_category_id' => $category->id,
            'author_id' => $admin->id,
            'meta_title' => 'Analytics test headline',
            'meta_description' => str_repeat('Useful news information. ', 5),
            'published_at' => now()->subMinute(),
        ]);
    }
}
