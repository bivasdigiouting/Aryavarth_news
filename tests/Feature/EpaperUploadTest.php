<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\EpaperEdition;
use App\Models\Role;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EpaperUploadTest extends TestCase
{
    use RefreshDatabase;

    public function test_editor_uploads_a_private_pdf_as_a_draft_edition(): void
    {
        Storage::fake('local');
        $admin = $this->adminWithRole('editor');

        $this->actingAs($admin, 'admin')
            ->get(route('admin.epaper.index'))
            ->assertOk()
            ->assertSee('Upload e-paper draft');

        $response = $this->actingAs($admin, 'admin')->post(route('admin.epaper.store'), [
            'title' => 'Aryavarth Daily Edition',
            'edition_name' => 'Morning edition',
            'edition_date' => '2026-12-15',
            'region' => 'India',
            'description' => 'The daily e-paper edition.',
            'file' => UploadedFile::fake()->createWithContent('daily-edition.pdf', "%PDF-1.7\nSample PDF content"),
        ]);
        $response->assertRedirect(route('admin.epaper.index'))->assertSessionHasNoErrors();

        $edition = EpaperEdition::query()->with('files')->firstOrFail();
        $file = $edition->files->firstOrFail();

        $this->assertSame('aryavarth-daily-edition', $edition->slug);
        $this->assertSame('draft', $edition->status);
        $this->assertSame('pdf', $file->type);
        Storage::disk('local')->assertExists($file->path);
    }

    public function test_author_cannot_manage_e_paper_uploads(): void
    {
        $admin = $this->adminWithRole('author');
        $edition = EpaperEdition::create([
            'title' => 'Draft edition',
            'slug' => 'draft-edition',
            'edition_date' => '2026-12-15',
            'status' => 'draft',
        ]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.epaper.index'))
            ->assertForbidden();

        $this->actingAs($admin, 'admin')
            ->post(route('admin.epaper.store'), [])
            ->assertForbidden();

        $this->actingAs($admin, 'admin')
            ->post(route('admin.epaper.publish', $edition))
            ->assertForbidden();

        $edition->refresh();
        $this->assertSame('draft', $edition->status);
    }

    public function test_non_pdf_upload_is_rejected_without_creating_an_edition(): void
    {
        Storage::fake('local');
        $admin = $this->adminWithRole('editor');

        $this->actingAs($admin, 'admin')
            ->from(route('admin.epaper.index'))
            ->post(route('admin.epaper.store'), [
                'title' => 'Invalid edition',
                'edition_date' => '2026-12-15',
                'file' => UploadedFile::fake()->createWithContent('edition.txt', 'not a PDF'),
            ])
            ->assertSessionHasErrors('file');

        $this->assertDatabaseCount('epaper_editions', 0);
        $this->assertDatabaseCount('epaper_files', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_editor_can_publish_an_uploaded_e_paper_edition(): void
    {
        Storage::fake('local');
        $admin = $this->adminWithRole('editor');

        $this->actingAs($admin, 'admin')->post(route('admin.epaper.store'), [
            'title' => 'Publishable Daily Edition',
            'edition_date' => '2026-12-15',
            'file' => UploadedFile::fake()->createWithContent('publishable.pdf', "%PDF-1.7\nSample PDF content"),
        ])->assertRedirect(route('admin.epaper.index'));

        $edition = EpaperEdition::query()->firstOrFail();
        $this->actingAs($admin, 'admin')
            ->get(route('admin.epaper.index'))
            ->assertOk()
            ->assertSee('Publish to frontend');

        $this->actingAs($admin, 'admin')
            ->post(route('admin.epaper.publish', $edition))
            ->assertRedirect(route('admin.epaper.index'))
            ->assertSessionHas('status', 'E-paper edition published on the public site.');

        $edition->refresh();
        $this->assertSame('published', $edition->status);
        $this->assertNotNull($edition->published_at);
        $this->get(route('epaper.index'))
            ->assertOk()
            ->assertSee($edition->title);
    }

    private function adminWithRole(string $roleSlug): Admin
    {
        $this->seed(RoleSeeder::class);
        $admin = Admin::factory()->create();
        $admin->roles()->attach(Role::query()->where('slug', $roleSlug)->firstOrFail());

        return $admin;
    }
}
