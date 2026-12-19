<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Article;
use App\Models\Category;
use App\Models\Role;
use App\Models\Tag;
use Database\Seeders\CategorySeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaxonomyManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_default_category_hierarchy_is_repeatable(): void
    {
        $this->seed(CategorySeeder::class);
        $this->seed(CategorySeeder::class);

        $india = Category::query()->where('slug', 'india')->firstOrFail();
        $world = Category::query()->where('slug', 'world')->firstOrFail();

        $this->assertSame(46, Category::query()->count());
        $this->assertSame(36, $india->children()->count());
        $this->assertSame(7, $world->children()->count());
        $this->assertDatabaseHas('categories', [
            'name' => 'Dadra and Nagar Haveli and Daman and Diu',
            'parent_id' => $india->id,
        ]);
    }

    public function test_editor_can_create_a_nested_category(): void
    {
        $admin = $this->adminWithRole('editor');
        $parent = Category::create(['name' => 'India', 'slug' => 'india', 'is_active' => true]);

        $response = $this->actingAs($admin, 'admin')->post(route('admin.categories.store'), [
            'name' => 'Maharashtra',
            'parent_id' => $parent->id,
            'sort_order' => 1,
            'show_in_menu' => true,
            'is_active' => true,
        ]);

        $category = Category::query()->where('slug', 'maharashtra')->firstOrFail();

        $response->assertRedirect(route('admin.categories.edit', $category));
        $this->assertModelExists($category);
        $this->assertSame($parent->id, $category->parent_id);
    }

    public function test_editor_can_create_an_approved_tag(): void
    {
        $admin = $this->adminWithRole('editor');

        $response = $this->actingAs($admin, 'admin')->post(route('admin.tags.store'), [
            'name' => 'State Election',
            'description' => 'Coverage of state elections.',
            'is_approved' => true,
        ]);

        $tag = Tag::query()->where('slug', 'state-election')->firstOrFail();

        $response->assertRedirect(route('admin.tags.edit', $tag));
        $this->assertModelExists($tag);
        $this->assertTrue($tag->is_approved);
    }

    public function test_author_cannot_manage_categories_or_tags(): void
    {
        $author = $this->adminWithRole('author');

        $this->actingAs($author, 'admin')
            ->get(route('admin.categories.index'))
            ->assertForbidden();

        $this->actingAs($author, 'admin')
            ->post(route('admin.tags.store'), ['name' => 'Restricted'])
            ->assertForbidden();

        $this->assertDatabaseCount('tags', 0);
    }

    public function test_editorial_management_pages_render_and_escape_article_text(): void
    {
        $admin = $this->adminWithRole('editor');
        $this->seed(CategorySeeder::class);
        $category = Category::query()->where('slug', 'india')->firstOrFail();
        $article = Article::create([
            'title' => '<script>alert(1)</script>',
            'slug' => 'safe-article-slug',
            'summary' => 'A safe summary.',
            'body' => 'Article body.',
            'language' => 'en',
            'status' => 'draft',
            'primary_category_id' => $category->id,
            'author_id' => $admin->id,
        ]);
        $article->categories()->attach($category->id, ['is_primary' => true]);
        $this->actingAs($admin, 'admin');

        $this->get(route('admin.articles.create'))->assertOk()->assertSee('Write news');
        $this->get(route('admin.articles.edit', $article))
            ->assertOk()
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false);
        $this->get(route('admin.categories.index'))->assertOk()->assertSee('Categories');
        $this->get(route('admin.tags.index'))->assertOk()->assertSee('Tags');
        $this->get(route('admin.media.index'))->assertOk()->assertSee('Media library');
    }

    private function adminWithRole(string $roleSlug): Admin
    {
        $this->seed(RoleSeeder::class);
        $admin = Admin::factory()->create();
        $admin->roles()->attach(Role::query()->where('slug', $roleSlug)->firstOrFail());

        return $admin;
    }
}
