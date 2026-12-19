<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Article;
use App\Models\Category;
use App\Models\Media;
use App\Models\Role;
use App\Models\Tag;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ArticleWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_editor_creates_review_article_with_category_and_tag_relations(): void
    {
        $admin = $this->adminWithRole('editor');
        $category = Category::create(['name' => 'India', 'slug' => 'india', 'is_active' => true]);
        $tag = Tag::create(['name' => 'Elections', 'slug' => 'elections', 'is_approved' => true]);

        $response = $this->actingAs($admin, 'admin')->post(route('admin.articles.store'), [
            ...$this->articlePayload($category),
            'tag_ids' => [$tag->id],
        ]);

        $article = Article::query()->where('title', 'Election results announced')->firstOrFail();

        $response->assertRedirect(route('admin.articles.edit', $article));
        $this->assertModelExists($article);
        $this->assertDatabaseHas('article_category', [
            'article_id' => $article->id,
            'category_id' => $category->id,
            'is_primary' => true,
        ]);
        $this->assertDatabaseHas('article_tag', [
            'article_id' => $article->id,
            'tag_id' => $tag->id,
        ]);
        $this->assertSame($admin->id, $article->author_id);
        $this->assertSame('review', $article->status);
        $this->assertSame(1, $tag->fresh()->usage_count);
    }

    public function test_primary_category_must_be_in_the_selected_categories(): void
    {
        $admin = $this->adminWithRole('editor');
        $primaryCategory = Category::create(['name' => 'India', 'slug' => 'india', 'is_active' => true]);
        $otherCategory = Category::create(['name' => 'World', 'slug' => 'world', 'is_active' => true]);

        $this->actingAs($admin, 'admin')
            ->from(route('admin.articles.create'))
            ->post(route('admin.articles.store'), [
                ...$this->articlePayload($primaryCategory),
                'category_ids' => [$otherCategory->id],
            ])
            ->assertSessionHasErrors('primary_category_id');

        $this->assertDatabaseCount('articles', 0);
    }

    public function test_empty_slug_is_generated_from_the_news_headline(): void
    {
        $admin = $this->adminWithRole('editor');
        $category = Category::create(['name' => 'India', 'slug' => 'india', 'is_active' => true]);

        $this->actingAs($admin, 'admin')
            ->post(route('admin.articles.store'), [
                ...$this->articlePayload($category),
                'slug' => '',
            ])
            ->assertRedirect();

        $article = Article::query()->where('title', 'Election results announced')->firstOrFail();

        $this->assertSame('election-results-announced', $article->slug);
    }

    public function test_editor_can_upload_and_attach_a_news_image_to_the_media_library(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        $admin = $this->adminWithRole('editor');
        $category = Category::create(['name' => 'India', 'slug' => 'india', 'is_active' => true]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.articles.create'))
            ->assertOk()
            ->assertSee('Upload and attach a new image')
            ->assertSee('Open media library')
            ->assertSee('AI drafting unavailable');

        $response = $this->actingAs($admin, 'admin')->post(route('admin.articles.store'), [
            ...$this->articlePayload($category),
            'featured_image' => UploadedFile::fake()->image('news.png', 640, 480),
            'featured_image_alt_text' => 'Election results announcement',
        ]);

        $article = Article::query()->where('title', 'Election results announced')->firstOrFail();
        $media = Media::query()->findOrFail($article->featured_media_id);

        $response->assertRedirect(route('admin.articles.edit', $article))->assertSessionHasNoErrors();
        $this->assertModelExists($media);
        $this->assertSame('Election results announcement', $media->alt_text);
        $this->assertSame('image/webp', $media->mime_type);
        Storage::disk('public')->assertExists($media->path);
        Storage::disk('local')->assertExists($media->original_path);
    }

    public function test_author_cannot_edit_another_admins_article(): void
    {
        $author = $this->adminWithRole('author');
        $otherAuthor = Admin::factory()->create();
        $category = Category::create(['name' => 'India', 'slug' => 'india', 'is_active' => true]);
        $article = $this->createArticle($otherAuthor, $category);

        $this->actingAs($author, 'admin')
            ->put(route('admin.articles.update', $article), [])
            ->assertForbidden();

        $this->assertSame('draft', $article->fresh()->status);
    }

    public function test_editor_updates_article_and_creates_a_slug_redirect_and_revision(): void
    {
        $admin = $this->adminWithRole('editor');
        $category = Category::create(['name' => 'India', 'slug' => 'india', 'is_active' => true]);
        $article = $this->createArticle($admin, $category);

        $response = $this->actingAs($admin, 'admin')->put(
            route('admin.articles.update', $article),
            $this->articlePayload($category, [
                'title' => 'Election results are final',
                'slug' => 'election-results-final',
            ]),
        );

        $article->refresh();

        $response->assertRedirect(route('admin.articles.edit', $article));
        $this->assertSame('election-results-final', $article->slug);
        $this->assertDatabaseHas('slug_redirects', [
            'old_slug' => 'election-results-announced',
            'new_slug' => 'election-results-final',
            'article_id' => $article->id,
        ]);
        $this->assertDatabaseHas('article_revisions', [
            'article_id' => $article->id,
            'title' => 'Election results announced',
            'slug' => 'election-results-announced',
        ]);
    }

    public function test_editor_can_publish_an_article_submitted_for_review(): void
    {
        $editor = $this->adminWithRole('editor');
        $category = Category::create(['name' => 'India', 'slug' => 'india', 'is_active' => true]);
        $article = $this->createArticle($editor, $category, ['status' => 'review']);

        $this->actingAs($editor, 'admin')
            ->post(route('admin.articles.publish', $article))
            ->assertRedirect(route('admin.articles.index'));

        $article->refresh();

        $this->assertSame('published', $article->status);
        $this->assertSame($editor->id, $article->verified_by);
        $this->assertNotNull($article->verified_at);
        $this->assertNotNull($article->published_at);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function articlePayload(Category $category, array $overrides = []): array
    {
        return array_merge([
            'title' => 'Election results announced',
            'slug' => 'election-results-announced',
            'summary' => 'Election results were announced today.',
            'key_points' => ['Results confirmed'],
            'body' => 'The election results were announced today.',
            'language' => 'en',
            'status' => 'review',
            'primary_category_id' => $category->id,
            'category_ids' => [$category->id],
            'meta_title' => 'Election results',
            'meta_description' => 'The latest election results.',
            'focus_keyword' => 'election results',
        ], $overrides);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createArticle(Admin $author, Category $category, array $overrides = []): Article
    {
        $article = Article::create(array_merge([
            'title' => 'Election results announced',
            'slug' => 'election-results-announced',
            'summary' => 'Election results were announced today.',
            'body' => 'The election results were announced today.',
            'language' => 'en',
            'status' => 'draft',
            'primary_category_id' => $category->id,
            'author_id' => $author->id,
        ], $overrides));

        $article->categories()->attach($category->id, ['is_primary' => true]);

        return $article;
    }

    private function adminWithRole(string $roleSlug): Admin
    {
        $this->seed(RoleSeeder::class);
        $admin = Admin::factory()->create();
        $role = Role::query()->where('slug', $roleSlug)->firstOrFail();
        $admin->roles()->attach($role);

        return $admin;
    }
}
