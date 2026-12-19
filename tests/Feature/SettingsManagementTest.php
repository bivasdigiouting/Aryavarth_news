<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Role;
use App\Models\Setting;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SettingsManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_save_public_site_settings_and_encrypted_ai_credentials(): void
    {
        Storage::fake('public');
        $admin = $this->adminWithRole('super-admin');
        $payload = $this->settingsPayload();
        $payload['logo'] = UploadedFile::fake()->image('site-logo.png', 360, 100);
        $payload['favicon'] = UploadedFile::fake()->image('site-icon.png', 32, 32);
        $payload['ai_enabled'] = '1';
        $payload['ai_api_key'] = 'test-secret-ai-key';

        $this->actingAs($admin, 'admin')
            ->get(route('admin.settings.edit'))
            ->assertOk()
            ->assertSee('Contact and branding')
            ->assertSee('Social and video links')
            ->assertSee('YouTube uploads playlist URL or ID')
            ->assertSee('AI provider settings');

        $this->actingAs($admin, 'admin')
            ->put(route('admin.settings.update'), $payload)
            ->assertRedirect(route('admin.settings.edit'))
            ->assertSessionHas('status', 'Site settings saved.');

        $this->assertSame('desk@aryavarth.news', Setting::get('site.contact_email'));
        $this->assertSame('The Aryavarth Express | Independent News', Setting::get('site.seo_title'));
        $this->assertSame('UUaryavarthuploads123456789', Setting::get('site.youtube_playlist_id'));
        $this->assertSame('https://x.com/AryavarthX', Setting::get('site.x_profile_url'));
        $this->assertSame(true, Setting::get('ai.enabled'));
        $this->assertSame('gpt-4o-mini', Setting::get('ai.model'));
        $this->assertSame('test-secret-ai-key', Setting::get('ai.api_key'));

        $apiKeySetting = Setting::query()->where('key', 'ai.api_key')->firstOrFail();
        $this->assertNotSame('test-secret-ai-key', $apiKeySetting->getRawOriginal('value'));
        $this->assertArrayNotHasKey('value', $apiKeySetting->toArray());
        $this->assertArrayNotHasKey('ai.api_key', Setting::getPublic());

        Storage::disk('public')->assertExists(Setting::get('site.logo_path'));
        Storage::disk('public')->assertExists(Setting::get('site.favicon_path'));

        $logoUrl = Storage::disk('public')->url(Setting::get('site.logo_path'));
        $faviconUrl = Storage::disk('public')->url(Setting::get('site.favicon_path'));
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('The Aryavarth Express | Independent News')
            ->assertSee('desk@aryavarth.news')
            ->assertSee($logoUrl, false)
            ->assertSee($faviconUrl, false)
            ->assertSee('Independent reporting for every reader.', false);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.settings.edit'))
            ->assertOk()
            ->assertSee('An encrypted API key is currently saved.')
            ->assertDontSee('test-secret-ai-key');
    }

    public function test_blank_api_key_keeps_the_saved_key_and_clear_option_removes_it(): void
    {
        $admin = $this->adminWithRole('super-admin');
        Setting::set('ai.api_key', 'preserve-this-key', 'ai', 'encrypted');

        $payload = $this->settingsPayload();
        $payload['ai_enabled'] = '1';

        $this->actingAs($admin, 'admin')
            ->put(route('admin.settings.update'), $payload)
            ->assertRedirect(route('admin.settings.edit'));

        $this->assertSame('preserve-this-key', Setting::get('ai.api_key'));
        $this->assertSame(true, Setting::get('ai.enabled'));

        unset($payload['ai_enabled']);
        $payload['clear_ai_api_key'] = '1';

        $this->actingAs($admin, 'admin')
            ->put(route('admin.settings.update'), $payload)
            ->assertRedirect(route('admin.settings.edit'));

        $this->assertNull(Setting::get('ai.api_key'));
        $this->assertSame(false, Setting::get('ai.enabled'));
    }

    public function test_super_admin_can_save_an_uploads_playlist_id_without_a_youtube_api_key(): void
    {
        $admin = $this->adminWithRole('super-admin');
        $payload = $this->settingsPayload();
        $payload['youtube_playlist'] = 'UUaryavarthuploads123456789';

        $this->actingAs($admin, 'admin')
            ->put(route('admin.settings.update'), $payload)
            ->assertRedirect(route('admin.settings.edit'));

        $this->assertSame('UUaryavarthuploads123456789', Setting::get('site.youtube_playlist_id'));
    }

    public function test_admin_without_settings_permission_cannot_view_or_update_settings(): void
    {
        $admin = $this->adminWithRole('author');

        $this->actingAs($admin, 'admin')
            ->get(route('admin.settings.edit'))
            ->assertForbidden();

        $this->actingAs($admin, 'admin')
            ->put(route('admin.settings.update'), [])
            ->assertForbidden();

        $this->assertDatabaseCount('settings', 0);
    }

    public function test_ai_cannot_be_enabled_without_an_api_key(): void
    {
        $admin = $this->adminWithRole('super-admin');
        $payload = $this->settingsPayload();
        $payload['ai_enabled'] = '1';

        $this->actingAs($admin, 'admin')
            ->from(route('admin.settings.edit'))
            ->put(route('admin.settings.update'), $payload)
            ->assertSessionHasErrors('ai_api_key');

        $this->assertDatabaseCount('settings', 0);
    }

    public function test_remote_ai_endpoint_must_use_https(): void
    {
        $admin = $this->adminWithRole('super-admin');
        $payload = $this->settingsPayload();
        $payload['ai_base_url'] = 'http://api.example.com/v1';

        $this->actingAs($admin, 'admin')
            ->from(route('admin.settings.edit'))
            ->put(route('admin.settings.update'), $payload)
            ->assertSessionHasErrors('ai_base_url');

        $this->assertDatabaseCount('settings', 0);
    }

    public function test_invalid_contact_email_and_logo_upload_are_rejected(): void
    {
        Storage::fake('public');
        $admin = $this->adminWithRole('super-admin');
        $payload = $this->settingsPayload();
        $payload['contact_email'] = 'not-an-email';
        $payload['logo'] = UploadedFile::fake()->createWithContent('logo.txt', 'not an image');

        $this->actingAs($admin, 'admin')
            ->from(route('admin.settings.edit'))
            ->put(route('admin.settings.update'), $payload)
            ->assertSessionHasErrors(['contact_email', 'logo']);

        $this->assertDatabaseCount('settings', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_social_links_reject_non_youtube_playlist_and_non_x_profile_urls(): void
    {
        $admin = $this->adminWithRole('super-admin');
        $payload = $this->settingsPayload();
        $payload['youtube_playlist'] = 'https://www.youtube.com/@aryavarth';
        $payload['x_profile_url'] = 'https://example.com/aryavarth';

        $this->actingAs($admin, 'admin')
            ->from(route('admin.settings.edit'))
            ->put(route('admin.settings.update'), $payload)
            ->assertSessionHasErrors(['youtube_playlist', 'x_profile_url']);

        $this->assertDatabaseCount('settings', 0);
    }

    public function test_super_admin_can_save_encrypted_search_console_credentials(): void
    {
        $admin = $this->adminWithRole('super-admin');
        $payload = $this->settingsPayload();
        $payload['search_console_client_id'] = 'client-id.apps.googleusercontent.com';
        $payload['search_console_client_secret'] = 'private-google-client-secret';
        $payload['search_console_property'] = 'sc-domain:aryavarth.news';

        $this->actingAs($admin, 'admin')
            ->get(route('admin.settings.edit'))
            ->assertOk()
            ->assertSee('Google Search Console')
            ->assertSee(route('admin.search-console.callback'), false);

        $this->actingAs($admin, 'admin')
            ->put(route('admin.settings.update'), $payload)
            ->assertRedirect(route('admin.settings.edit'));

        $this->assertSame(
            'client-id.apps.googleusercontent.com',
            Setting::get('search_console.client_id'),
        );
        $this->assertSame('private-google-client-secret', Setting::get('search_console.client_secret'));
        $this->assertSame('sc-domain:aryavarth.news', Setting::get('search_console.property'));

        $secret = Setting::query()->where('key', 'search_console.client_secret')->firstOrFail();
        $this->assertNotSame('private-google-client-secret', $secret->getRawOriginal('value'));

        $this->actingAs($admin, 'admin')
            ->get(route('admin.settings.edit'))
            ->assertOk()
            ->assertDontSee('private-google-client-secret')
            ->assertSee('An encrypted client secret is saved.');
    }

    public function test_search_console_requires_a_complete_valid_configuration(): void
    {
        $admin = $this->adminWithRole('super-admin');
        $payload = $this->settingsPayload();
        $payload['search_console_client_id'] = 'client-id';
        $payload['search_console_client_secret'] = 'private-google-client-secret';
        $payload['search_console_property'] = 'http://example.com';

        $this->actingAs($admin, 'admin')
            ->from(route('admin.settings.edit'))
            ->put(route('admin.settings.update'), $payload)
            ->assertSessionHasErrors('search_console_property');

        $this->assertDatabaseCount('settings', 0);
    }

    private function adminWithRole(string $roleSlug): Admin
    {
        $this->seed(RoleSeeder::class);
        $admin = Admin::factory()->create();
        $admin->roles()->attach(Role::query()->where('slug', $roleSlug)->firstOrFail());

        return $admin;
    }

    /**
     * @return array<string, string>
     */
    private function settingsPayload(): array
    {
        return [
            'contact_email' => 'desk@aryavarth.news',
            'seo_title' => 'The Aryavarth Express | Independent News',
            'seo_description' => 'Independent reporting for every reader.',
            'seo_keywords' => 'news, journalism, India',
            'youtube_playlist' => 'https://www.youtube.com/playlist?list=UUaryavarthuploads123456789',
            'x_profile_url' => 'https://x.com/AryavarthX',
            'ai_provider' => 'openai',
            'ai_base_url' => 'https://api.openai.com/v1',
            'ai_model' => 'gpt-4o-mini',
            'ai_max_tokens' => '2048',
            'ai_temperature' => '0.4',
            'ai_system_prompt' => 'Write accurate and clearly attributed news drafts.',
        ];
    }
}
