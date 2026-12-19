<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Article;
use App\Models\Category;
use App\Models\Comment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ArticleCommentControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_guest_is_prompted_to_sign_in_before_commenting(): void
    {
        $article = $this->createArticle();

        $this->from(route('news.show', $article))
            ->post(route('news.comments.store', $article), ['content' => 'A reader comment'])
            ->assertRedirect(route('login'));

        $this->assertDatabaseCount('comments', 0);

        $this->get(route('news.show', $article))
            ->assertOk()
            ->assertSee('Sign in to comment')
            ->assertSee(route('login'), false)
            ->assertSee(route('register'), false);
    }

    public function test_an_authenticated_reader_can_comment_and_content_is_escaped(): void
    {
        $article = $this->createArticle();
        $reader = User::factory()->create();
        $content = '<script>alert("reader")</script>';

        $this->loginAs($reader);

        $this->withHeader('referer', route('news.show', $article))
            ->post(route('news.comments.store', $article), ['content' => $content])
            ->assertRedirect(route('news.show', $article))
            ->assertSessionHas('comment_success', 'Your comment has been published.');

        $this->assertDatabaseHas('comments', [
            'article_id' => $article->id,
            'user_id' => $reader->id,
            'content' => $content,
            'is_approved' => true,
        ]);
        $this->assertDatabaseHas('articles', [
            'id' => $article->id,
            'comment_count' => 1,
        ]);

        $this->get(route('news.show', $article))
            ->assertOk()
            ->assertSee($content)
            ->assertDontSee($content, false)
            ->assertSee($reader->name);
    }

    #[DataProvider('invalidCommentContents')]
    public function test_an_authenticated_reader_cannot_submit_invalid_comment_content(string $content): void
    {
        $article = $this->createArticle();
        $reader = User::factory()->create();

        $this->loginAs($reader);

        $this->withHeader('referer', route('news.show', $article))
            ->post(route('news.comments.store', $article), ['content' => $content])
            ->assertRedirect(route('news.show', $article))
            ->assertSessionHasErrors(['content']);

        $this->assertDatabaseCount('comments', 0);
    }

    public static function invalidCommentContents(): array
    {
        return [
            'empty content' => [''],
            'content exceeds maximum length' => [str_repeat('a', 2001)],
        ];
    }

    public function test_an_authenticated_reader_cannot_comment_on_unpublished_news(): void
    {
        $article = $this->createArticle('draft');
        $reader = User::factory()->create();

        $this->loginAs($reader);

        $this->post(route('news.comments.store', $article), ['content' => 'A reader comment'])
            ->assertNotFound();

        $this->assertDatabaseCount('comments', 0);
    }

    public function test_a_newly_registered_reader_can_comment_without_signing_in_again(): void
    {
        Notification::fake();
        $article = $this->createArticle();

        $this->post(route('register.store'), [
            'name' => 'New Reader',
            'email' => 'new-reader@example.test',
            'password' => 'a-strong-password',
            'password_confirmation' => 'a-strong-password',
            'terms' => '1',
        ])->assertRedirect(route('verification.notice'));

        $reader = User::query()->where('email', 'new-reader@example.test')->firstOrFail();
        $this->assertAuthenticatedAs($reader, 'web');

        $this->withHeader('referer', route('news.show', $article))
            ->post(route('news.comments.store', $article), ['content' => 'I just joined the conversation.'])
            ->assertRedirect(route('news.show', $article));

        $this->assertDatabaseHas('comments', [
            'article_id' => $article->id,
            'user_id' => $reader->id,
            'content' => 'I just joined the conversation.',
        ]);
    }

    public function test_hidden_and_unapproved_comments_are_not_shown_to_readers(): void
    {
        $article = $this->createArticle();
        $reader = User::factory()->create();

        Comment::create([
            'article_id' => $article->id,
            'user_id' => $reader->id,
            'content' => 'This comment is awaiting approval.',
            'is_approved' => false,
        ]);
        Comment::create([
            'article_id' => $article->id,
            'user_id' => $reader->id,
            'content' => 'This comment has been hidden.',
            'is_approved' => true,
            'is_hidden' => true,
        ]);

        $this->get(route('news.show', $article))
            ->assertOk()
            ->assertDontSee('This comment is awaiting approval.')
            ->assertDontSee('This comment has been hidden.');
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
            'title' => 'Reader comment news',
            'slug' => 'reader-comment-news-'.$status,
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

    private function loginAs(User $reader): void
    {
        $this->post(route('login.store'), [
            'email' => $reader->email,
            'password' => 'password',
        ])->assertRedirect(route('home'));
    }
}
