<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Article;
use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ArticleRatingControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_guest_can_rate_published_news_and_change_their_rating(): void
    {
        $article = $this->createArticle();
        $visitorToken = 'reader-browser-session';

        $this->assertGuest('web');

        $this->withSession(['article_rating_visitor_id' => $visitorToken])
            ->from(route('news.show', $article))
            ->post(route('news.rating.store', $article), ['rating' => 4])
            ->assertRedirect(route('news.show', $article))
            ->assertSessionHas('rating_success', 'Thanks for rating this story.');

        $this->assertDatabaseHas('article_ratings', [
            'article_id' => $article->id,
            'visitor_key' => hash('sha256', $visitorToken),
            'rating' => 4,
        ]);

        $this->withSession(['article_rating_visitor_id' => $visitorToken])
            ->from(route('news.show', $article))
            ->post(route('news.rating.store', $article), ['rating' => 2])
            ->assertRedirect(route('news.show', $article));

        $this->assertDatabaseCount('article_ratings', 1);
        $this->assertDatabaseHas('article_ratings', [
            'article_id' => $article->id,
            'visitor_key' => hash('sha256', $visitorToken),
            'rating' => 2,
        ]);

        $this->get(route('news.show', $article))
            ->assertOk()
            ->assertSee('2.0 / 5')
            ->assertSee('1 rating');

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('2.0 / 5')
            ->assertSee('1 rating');
    }

    public function test_a_guest_can_read_news_and_see_the_rating_form(): void
    {
        $article = $this->createArticle();

        $this->get(route('news.show', $article))
            ->assertOk()
            ->assertSee('Rate this story')
            ->assertSee(route('news.rating.store', $article), false)
            ->assertSee('5 stars');
    }

    #[DataProvider('invalidRatings')]
    public function test_a_guest_cannot_submit_a_rating_outside_one_to_five(mixed $rating): void
    {
        $article = $this->createArticle();

        $this->from(route('news.show', $article))
            ->post(route('news.rating.store', $article), ['rating' => $rating])
            ->assertRedirect(route('news.show', $article))
            ->assertSessionHasErrors(['rating']);

        $this->assertDatabaseCount('article_ratings', 0);
    }

    public static function invalidRatings(): array
    {
        return [
            'below minimum' => [0],
            'above maximum' => [6],
            'fractional value' => [2.5],
        ];
    }

    public function test_a_guest_cannot_rate_unpublished_news(): void
    {
        $article = $this->createArticle('draft');

        $this->post(route('news.rating.store', $article), ['rating' => 5])
            ->assertNotFound();

        $this->assertDatabaseCount('article_ratings', 0);
    }

    private function createArticle(string $status = 'published'): Article
    {
        $admin = Admin::factory()->create();
        $category = Category::create([
            'name' => 'India',
            'slug' => 'india',
            'is_active' => true,
        ]);
        $article = Article::create([
            'title' => 'Reader rated news',
            'slug' => 'reader-rated-news-'.$status,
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
