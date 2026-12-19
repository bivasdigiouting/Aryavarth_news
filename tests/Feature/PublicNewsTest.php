<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Article;
use App\Models\Category;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicNewsTest extends TestCase
{
    use RefreshDatabase;

    public function test_published_news_is_listed_and_shows_the_publisher_byline(): void
    {
        $article = $this->createArticle('published');

        $this->get(route('home'))
            ->assertOk()
            ->assertSee($article->title)
            ->assertSee('The Aryavarth Express');

        $this->get(route('news.show', $article))
            ->assertOk()
            ->assertSee($article->title)
            ->assertSee('The Aryavarth Express')
            ->assertSee($article->body);
    }

    public function test_configured_video_playlist_is_inserted_mid_story_and_x_profile_is_shown_at_the_end(): void
    {
        $article = $this->createArticle('published');
        $article->update([
            'body' => "First news paragraph.\nSecond news paragraph.\nThird news paragraph.",
        ]);
        Setting::set('site.youtube_playlist_id', 'UUaryavarthuploads123456789', 'site');
        Setting::set('site.x_profile_url', 'https://x.com/AryavarthX', 'site', 'string', '', true);

        $this->get(route('news.show', $article))
            ->assertOk()
            ->assertSee('https://www.youtube-nocookie.com/embed/videoseries?list=UUaryavarthuploads123456789&amp;rel=0', false)
            ->assertSee('https://x.com/AryavarthX', false)
            ->assertSeeInOrder([
                'First news paragraph.',
                'youtube-nocookie.com/embed/videoseries',
                'Second news paragraph.',
                'Third news paragraph.',
                'Follow us on X',
            ], false);
    }

    public function test_unpublished_news_is_not_publicly_accessible(): void
    {
        $article = $this->createArticle('draft');

        $this->get(route('news.show', $article))
            ->assertNotFound();
    }

    public function test_homepage_shows_a_real_empty_state_instead_of_sample_stories(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('No published news just yet')
            ->assertSee(route('epaper.index'), false)
            ->assertDontSee('Rethinking the city, one neighbourhood at a time');
    }

    public function test_category_page_lists_published_news_from_its_active_subcategories(): void
    {
        $india = Category::create(['name' => 'India', 'slug' => 'india', 'is_active' => true]);
        $maharashtra = Category::create([
            'name' => 'Maharashtra',
            'slug' => 'maharashtra',
            'parent_id' => $india->id,
            'is_active' => true,
        ]);
        $world = Category::create(['name' => 'World', 'slug' => 'world', 'is_active' => true]);

        $indiaNews = $this->createArticle('published', $maharashtra, 'Maharashtra news story');
        $worldNews = $this->createArticle('published', $world, 'World news story');
        $draftNews = $this->createArticle('draft', $india, 'India draft story');

        $this->get(route('home'))
            ->assertOk()
            ->assertSee(route('news.category', $india), false);

        $this->get(route('news.category', $india))
            ->assertOk()
            ->assertSee($indiaNews->title)
            ->assertDontSee($worldNews->title)
            ->assertDontSee($draftNews->title)
            ->assertSee($maharashtra->name);
    }

    private function createArticle(
        string $status,
        ?Category $category = null,
        string $title = 'Public news headline',
    ): Article {
        $admin = Admin::factory()->create();
        $category ??= Category::create(['name' => 'India', 'slug' => 'india', 'is_active' => true]);
        $article = Article::create([
            'title' => $title,
            'slug' => str($title)->slug()->toString(),
            'summary' => 'A verified news summary.',
            'body' => 'The complete news story.',
            'language' => 'en',
            'status' => $status,
            'primary_category_id' => $category->id,
            'author_id' => $admin->id,
            'published_at' => $status === 'published' ? now()->subMinute() : null,
        ]);

        $article->categories()->attach($category->id, ['is_primary' => true]);

        return $article;
    }
}
