<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Media;
use App\Models\Role;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MediaUploadTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_without_media_permission_cannot_open_media_library(): void
    {
        $this->seed(RoleSeeder::class);
        $admin = Admin::factory()->create();
        $admin->roles()->attach(Role::query()->where('slug', 'author')->firstOrFail());

        $this->actingAs($admin, 'admin')
            ->get(route('admin.media.index'))
            ->assertForbidden();
    }

    public function test_editor_uploads_webp_variants_and_keeps_the_original_private(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        $this->seed(RoleSeeder::class);
        $admin = Admin::factory()->create();
        $admin->roles()->attach(Role::query()->where('slug', 'editor')->firstOrFail());

        $response = $this->actingAs($admin, 'admin')->post(route('admin.media.store'), [
            'image' => UploadedFile::fake()->image('news.png', 640, 480),
            'alt_text' => 'Election results announcement',
            'credit' => 'Aryavarth News',
        ]);
        $response->assertRedirect(route('admin.media.index'))->assertSessionHasNoErrors();

        $media = Media::query()->firstOrFail();

        $this->assertModelExists($media);
        $this->assertSame('image/webp', $media->mime_type);
        $this->assertSame('public', $media->disk);
        $this->assertSame('local', $media->original_disk);
        $this->assertSame(640, $media->width);
        $this->assertSame(480, $media->height);
        Storage::disk('local')->assertExists($media->original_path);
        Storage::disk('public')->assertMissing($media->original_path);

        foreach (['thumbnail', 'medium', 'large'] as $variant) {
            Storage::disk('public')->assertExists($media->responsive_paths[$variant]);
        }

        $convertedImage = new \Imagick(Storage::disk('public')->path($media->path));
        $this->assertSame('WEBP', $convertedImage->getImageFormat());
        $convertedImage->clear();
    }

    public function test_non_image_upload_is_rejected_without_storing_a_media_record(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        $this->seed(RoleSeeder::class);
        $admin = Admin::factory()->create();
        $admin->roles()->attach(Role::query()->where('slug', 'editor')->firstOrFail());

        $this->actingAs($admin, 'admin')
            ->from(route('admin.media.index'))
            ->post(route('admin.media.store'), [
                'image' => UploadedFile::fake()->createWithContent('payload.exe', 'not an image'),
                'alt_text' => 'Not an image',
            ])
            ->assertSessionHasErrors('image');

        $this->assertDatabaseCount('media', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_svg_upload_is_sanitized_before_being_published_as_webp(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        $this->seed(RoleSeeder::class);
        $admin = Admin::factory()->create();
        $admin->roles()->attach(Role::query()->where('slug', 'editor')->firstOrFail());

        $this->actingAs($admin, 'admin')->post(route('admin.media.store'), [
            'image' => UploadedFile::fake()->createWithContent(
                'graphic.svg',
                '<svg xmlns="http://www.w3.org/2000/svg" width="100" height="100"><script>alert(1)</script><rect width="100" height="100" fill="red"/></svg>',
            ),
            'alt_text' => 'Red square graphic',
        ])->assertRedirect(route('admin.media.index'))->assertSessionHasNoErrors();

        $media = Media::query()->firstOrFail();
        $convertedImage = new \Imagick(Storage::disk('public')->path($media->path));

        $this->assertSame('WEBP', $convertedImage->getImageFormat());
        $this->assertSame('image/webp', $media->mime_type);
        Storage::disk('public')->assertExists($media->path);
        $convertedImage->clear();
    }
}
