<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateSettingsRequest;
use App\Models\Admin;
use App\Models\Setting;
use App\Support\SiteSettings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Throwable;

class SettingsController extends Controller
{
    public function edit(): View
    {
        $admin = Auth::guard('admin')->user();
        abort_unless($admin instanceof Admin && $admin->hasPermission('settings.manage'), 403);

        $siteSettings = SiteSettings::forPublicSite();
        $aiSettings = Setting::query()
            ->where('group', 'ai')
            ->where('key', '!=', 'ai.api_key')
            ->get()
            ->mapWithKeys(fn (Setting $setting): array => [$setting->key => $setting->value])
            ->all();

        $settings = [
            ...$siteSettings,
            'ai_enabled' => $aiSettings['ai.enabled'] ?? false,
            'ai_provider' => $aiSettings['ai.provider'] ?? 'openai',
            'ai_base_url' => $aiSettings['ai.base_url'] ?? 'https://api.openai.com/v1',
            'ai_model' => $aiSettings['ai.model'] ?? 'gpt-4o-mini',
            'ai_api_key_configured' => Setting::query()
                ->where('key', 'ai.api_key')
                ->whereNotNull('value')
                ->exists(),
            'search_console_client_id' => Setting::get('search_console.client_id', ''),
            'search_console_property' => Setting::get('search_console.property', ''),
            'search_console_client_secret_configured' => Setting::query()
                ->where('key', 'search_console.client_secret')
                ->whereNotNull('value')
                ->exists(),
            'search_console_connected' => filled(Setting::get('search_console.refresh_token')),
            'search_console_last_synced_at' => Setting::get('search_console.last_synced_at'),
            'search_console_callback_url' => route('admin.search-console.callback'),
            'youtube_playlist_id' => Setting::get('site.youtube_playlist_id', ''),
            'ai_max_tokens' => $aiSettings['ai.max_tokens'] ?? 2048,
            'ai_temperature' => $aiSettings['ai.temperature'] ?? 0.4,
            'ai_system_prompt' => $aiSettings['ai.system_prompt'] ?? '',
        ];

        return view('admin.settings.edit', compact('settings'));
    }

    public function update(UpdateSettingsRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $storedPaths = [];
        $oldPathsToDelete = [];
        $oldLogoPath = Setting::get('site.logo_path');
        $oldFaviconPath = Setting::get('site.favicon_path');
        $youtubePlaylistId = SiteSettings::youtubePlaylistId($validated['youtube_playlist'] ?? null);
        $xProfileUrl = SiteSettings::xProfileUrl($validated['x_profile_url'] ?? null);

        try {
            $logoPath = $request->file('logo') instanceof UploadedFile
                ? $this->storePublicImage($request->file('logo'), $storedPaths)
                : null;
            $faviconPath = $request->file('favicon') instanceof UploadedFile
                ? $this->storePublicImage($request->file('favicon'), $storedPaths)
                : null;

            DB::transaction(function () use ($validated, $logoPath, $faviconPath, $youtubePlaylistId, $xProfileUrl): void {
                Setting::set('site.contact_email', $validated['contact_email'], 'site', 'string', 'Public contact email.', true);
                Setting::set('site.seo_title', $validated['seo_title'] ?? '', 'site', 'string', 'Default page title for search engines.', true);
                Setting::set('site.seo_description', $validated['seo_description'] ?? '', 'site', 'string', 'Default page description for search engines.', true);
                Setting::set('site.seo_keywords', $validated['seo_keywords'] ?? '', 'site', 'string', 'Default search keywords.', true);
                Setting::set('site.youtube_playlist_id', $youtubePlaylistId ?? '', 'site', 'string', 'YouTube uploads playlist ID.');
                Setting::set('site.x_profile_url', $xProfileUrl ?? '', 'site', 'string', 'Public X profile URL.', true);
                Setting::set('site.facebook_url', $validated['facebook_url'] ?? '', 'site', 'string', 'Public Facebook URL.', true);
                Setting::set('site.instagram_url', $validated['instagram_url'] ?? '', 'site', 'string', 'Public Instagram URL.', true);
                Setting::set('site.youtube_url', $validated['youtube_url'] ?? '', 'site', 'string', 'Public YouTube URL.', true);
                Setting::set('site.linkedin_url', $validated['linkedin_url'] ?? '', 'site', 'string', 'Public LinkedIn URL.', true);
                Setting::set('site.telegram_url', $validated['telegram_url'] ?? '', 'site', 'string', 'Public Telegram URL.', true);
                Setting::set('site.contact_us_content', $validated['contact_us_content'] ?? '', 'site', 'string', 'Contact Us page content.', true);
                Setting::set('site.about_cmd_content', $validated['about_cmd_content'] ?? '', 'site', 'string', 'About CMD page content.', true);
                Setting::set('site.our_team_content', $validated['our_team_content'] ?? '', 'site', 'string', 'Our Team page content.', true);
                Setting::set('site.business_links', $validated['business_links'] ?? '', 'site', 'string', 'Other business website links.', true);
                Setting::set('site.adsense_enabled', (bool) ($validated['adsense_enabled'] ?? false), 'site', 'boolean', 'Whether Google AdSense is enabled.', true);
                Setting::set('site.adsense_client_id', SiteSettings::adsenseClientId($validated['adsense_client_id'] ?? null) ?? '', 'site', 'string', 'Google AdSense Publisher ID.', true);
                Setting::set('site.adsense_slot_header', SiteSettings::adsenseSlotId($validated['adsense_slot_header'] ?? null) ?? '', 'site', 'string', 'Google AdSense header banner slot ID.', true);
                Setting::set('site.adsense_slot_in_article', SiteSettings::adsenseSlotId($validated['adsense_slot_in_article'] ?? null) ?? '', 'site', 'string', 'Google AdSense in-article slot ID.', true);
                Setting::set('site.adsense_slot_sidebar', SiteSettings::adsenseSlotId($validated['adsense_slot_sidebar'] ?? null) ?? '', 'site', 'string', 'Google AdSense sidebar slot ID.', true);

                if ($logoPath !== null) {
                    Setting::set('site.logo_path', $logoPath, 'site', 'string', 'Public site logo path.');
                }

                if ($faviconPath !== null) {
                    Setting::set('site.favicon_path', $faviconPath, 'site', 'string', 'Public site favicon path.');
                }

                Setting::set('ai.enabled', $validated['ai_enabled'] ?? false, 'ai', 'boolean', 'Whether AI configuration is enabled.');
                Setting::set('ai.provider', $validated['ai_provider'], 'ai', 'string', 'Configured AI provider.');
                Setting::set('ai.base_url', $validated['ai_base_url'], 'ai', 'string', 'AI API base URL.');
                Setting::set('ai.model', $validated['ai_model'], 'ai', 'string', 'Configured AI model identifier.');
                Setting::set('ai.max_tokens', $validated['ai_max_tokens'], 'ai', 'integer', 'Maximum generated tokens.');
                Setting::set('ai.temperature', $validated['ai_temperature'], 'ai', 'float', 'AI response temperature.');
                Setting::set('ai.system_prompt', $validated['ai_system_prompt'] ?? '', 'ai', 'string', 'Editorial instructions for AI generation.');

                if ($validated['clear_ai_api_key'] ?? false) {
                    Setting::set('ai.api_key', null, 'ai', 'encrypted', 'Encrypted AI provider API key.');
                } elseif (filled($validated['ai_api_key'] ?? null)) {
                    Setting::set('ai.api_key', $validated['ai_api_key'], 'ai', 'encrypted', 'Encrypted AI provider API key.');
                }

                if (array_key_exists('search_console_client_id', $validated)) {
                    Setting::set(
                        'search_console.client_id',
                        $validated['search_console_client_id'] ?? '',
                        'search_console',
                        'string',
                        'Google OAuth client ID.',
                    );
                }

                if (array_key_exists('search_console_property', $validated)) {
                    Setting::set(
                        'search_console.property',
                        $validated['search_console_property'] ?? '',
                        'search_console',
                        'string',
                        'Google Search Console property URL or domain property.',
                    );
                }

                if ($validated['clear_search_console_client_secret'] ?? false) {
                    Setting::set('search_console.client_secret', null, 'search_console', 'encrypted', 'Encrypted Google OAuth client secret.');
                    Setting::set('search_console.refresh_token', null, 'search_console', 'encrypted', 'Encrypted Google Search Console refresh token.');
                    Setting::set('search_console.last_synced_at', null, 'search_console', 'string', 'Last successful Search Console sync time.');
                } elseif (filled($validated['search_console_client_secret'] ?? null)) {
                    Setting::set(
                        'search_console.client_secret',
                        $validated['search_console_client_secret'],
                        'search_console',
                        'encrypted',
                        'Encrypted Google OAuth client secret.',
                    );
                }
            });
        } catch (Throwable $exception) {
            if ($storedPaths !== []) {
                Storage::disk('public')->delete($storedPaths);
            }

            throw $exception;
        }

        if ($logoPath !== null && is_string($oldLogoPath) && $oldLogoPath !== '') {
            $oldPathsToDelete[] = $oldLogoPath;
        }

        if ($faviconPath !== null && is_string($oldFaviconPath) && $oldFaviconPath !== '') {
            $oldPathsToDelete[] = $oldFaviconPath;
        }

        if ($oldPathsToDelete !== []) {
            Storage::disk('public')->delete(array_unique($oldPathsToDelete));
        }

        return redirect()
            ->route('admin.settings.edit')
            ->with('status', 'Site settings saved.');
    }

    /**
     * @param  array<int, string>  $storedPaths
     */
    private function storePublicImage(UploadedFile $file, array &$storedPaths): string
    {
        $path = $file->store('site/branding', 'public');

        if (! is_string($path)) {
            throw new RuntimeException('Unable to store the uploaded site image.');
        }

        $storedPaths[] = $path;

        return $path;
    }
}
