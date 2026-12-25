<?php

namespace App\Http\Requests\Admin;

use App\Models\Admin;
use App\Models\Setting;
use App\Support\SiteSettings;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Validator;

class UpdateSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        $admin = Auth::guard('admin')->user();

        return $admin instanceof Admin && $admin->hasPermission('settings.manage');
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'contact_email' => ['required', 'email:rfc', 'max:255'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'favicon' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp,ico', 'extensions:png,jpg,jpeg,webp,ico', 'max:1024'],
            'seo_title' => ['nullable', 'string', 'max:70'],
            'seo_description' => ['nullable', 'string', 'max:320'],
            'seo_keywords' => ['nullable', 'string', 'max:500'],
            'youtube_playlist' => ['nullable', 'string', 'max:255'],
            'x_profile_url' => ['nullable', 'url', 'max:255'],
            'facebook_url' => ['nullable', 'url', 'max:255'],
            'instagram_url' => ['nullable', 'url', 'max:255'],
            'youtube_url' => ['nullable', 'url', 'max:255'],
            'linkedin_url' => ['nullable', 'url', 'max:255'],
            'telegram_url' => ['nullable', 'url', 'max:255'],
            'contact_us_content' => ['nullable', 'string', 'max:20000'],
            'about_cmd_content' => ['nullable', 'string', 'max:20000'],
            'our_team_content' => ['nullable', 'string', 'max:20000'],
            'business_links' => ['nullable', 'string', 'max:5000'],
            'ai_enabled' => ['sometimes', 'boolean'],
            'ai_provider' => ['required', 'in:openai,anthropic,gemini,openai_compatible'],
            'ai_base_url' => ['required', 'url', 'max:255'],
            'ai_model' => ['required', 'string', 'max:120'],
            'ai_api_key' => ['nullable', 'string', 'max:4096'],
            'clear_ai_api_key' => ['sometimes', 'boolean'],
            'ai_max_tokens' => ['required', 'integer', 'min:128', 'max:16384'],
            'ai_temperature' => ['required', 'numeric', 'between:0,2'],
            'ai_system_prompt' => ['nullable', 'string', 'max:2000'],
            'search_console_client_id' => ['nullable', 'string', 'max:255'],
            'search_console_property' => ['nullable', 'string', 'max:255'],
            'search_console_client_secret' => ['nullable', 'string', 'max:4096'],
            'clear_search_console_client_secret' => ['sometimes', 'boolean'],
            'adsense_enabled' => ['sometimes', 'boolean'],
            'adsense_client_id' => ['nullable', 'string', 'max:40'],
            'adsense_slot_header' => ['nullable', 'string', 'max:30'],
            'adsense_slot_in_article' => ['nullable', 'string', 'max:30'],
            'adsense_slot_sidebar' => ['nullable', 'string', 'max:30'],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $youtubePlaylist = $this->input('youtube_playlist');

                if (is_string($youtubePlaylist) && trim($youtubePlaylist) !== '' && SiteSettings::youtubePlaylistId($youtubePlaylist) === null) {
                    $validator->errors()->add('youtube_playlist', 'Enter a YouTube uploads playlist URL or playlist ID.');
                }

                $xProfileUrl = $this->input('x_profile_url');

                if (is_string($xProfileUrl) && trim($xProfileUrl) !== '' && SiteSettings::xProfileUrl($xProfileUrl) === null) {
                    $validator->errors()->add('x_profile_url', 'Enter a valid HTTPS X or Twitter profile URL.');
                }

                $adsenseClientId = $this->input('adsense_client_id');

                if (is_string($adsenseClientId) && trim($adsenseClientId) !== '' && SiteSettings::adsenseClientId($adsenseClientId) === null) {
                    $validator->errors()->add('adsense_client_id', 'Enter a valid Google AdSense Publisher ID (e.g., ca-pub-1234567890123456).');
                }

                if ($this->boolean('adsense_enabled') && SiteSettings::adsenseClientId($adsenseClientId) === null) {
                    $validator->errors()->add('adsense_client_id', 'A valid Google AdSense Publisher ID is required when AdSense is enabled.');
                }

                foreach (['adsense_slot_header', 'adsense_slot_in_article', 'adsense_slot_sidebar'] as $slotField) {
                    $slotValue = $this->input($slotField);

                    if (is_string($slotValue) && trim($slotValue) !== '' && SiteSettings::adsenseSlotId($slotValue) === null) {
                        $validator->errors()->add($slotField, 'Enter a valid numeric AdSense slot ID.');
                    }
                }

                $searchConsoleClientId = $this->input(
                    'search_console_client_id',
                    Setting::get('search_console.client_id'),
                );
                $searchConsoleProperty = $this->input(
                    'search_console_property',
                    Setting::get('search_console.property'),
                );
                $hasSavedSecret = Setting::query()
                    ->where('key', 'search_console.client_secret')
                    ->whereNotNull('value')
                    ->exists();
                $hasSearchConsoleSecret = filled($this->input('search_console_client_secret'))
                    || ($hasSavedSecret && ! $this->boolean('clear_search_console_client_secret'));
                $hasSearchConsoleConfiguration = ! $this->boolean('clear_search_console_client_secret')
                    && (filled($searchConsoleClientId) || filled($searchConsoleProperty) || $hasSearchConsoleSecret);

                if ($hasSearchConsoleConfiguration) {
                    if (! filled($searchConsoleClientId)) {
                        $validator->errors()->add('search_console_client_id', 'Enter the Google OAuth client ID.');
                    }

                    if (! filled($searchConsoleProperty)) {
                        $validator->errors()->add('search_console_property', 'Enter the Search Console property URL or domain property.');
                    } elseif (! $this->isValidSearchConsoleProperty((string) $searchConsoleProperty)) {
                        $validator->errors()->add('search_console_property', 'Use an HTTPS property URL or a domain property such as sc-domain:example.com.');
                    }

                    if (! $hasSearchConsoleSecret) {
                        $validator->errors()->add('search_console_client_secret', 'Enter the Google OAuth client secret.');
                    }
                }

                $baseUrl = $this->input('ai_base_url');

                if (is_string($baseUrl) && filter_var($baseUrl, FILTER_VALIDATE_URL)) {
                    $urlParts = parse_url($baseUrl);

                    if (is_array($urlParts)) {
                        $isSecure = strtolower($urlParts['scheme'] ?? '') === 'https';
                        $isLocal = in_array($urlParts['host'] ?? null, ['localhost', '127.0.0.1', '::1', '[::1]'], true);

                        if (! $isSecure && ! $isLocal) {
                            $validator->errors()->add('ai_base_url', 'Use HTTPS for remote AI provider endpoints.');
                        }
                    }
                }

                if (! $this->boolean('ai_enabled')) {
                    return;
                }

                if ($this->boolean('ai_enabled') && $this->boolean('clear_ai_api_key')) {
                    $validator->errors()->add('clear_ai_api_key', 'Disable AI configuration before clearing its API key.');

                    return;
                }

                if (filled($this->input('ai_api_key'))) {
                    return;
                }

                $hasSavedKey = Setting::query()
                    ->where('key', 'ai.api_key')
                    ->whereNotNull('value')
                    ->exists();

                if (! $hasSavedKey) {
                    $validator->errors()->add('ai_api_key', 'Add an API key before enabling AI configuration.');
                }
            },
        ];
    }

    private function isValidSearchConsoleProperty(string $property): bool
    {
        if (preg_match('/\Asc-domain:[A-Za-z0-9.-]+\z/', $property) === 1) {
            return true;
        }

        if (filter_var($property, FILTER_VALIDATE_URL) === false) {
            return false;
        }

        $parts = parse_url($property);

        return is_array($parts)
            && strtolower($parts['scheme'] ?? '') === 'https'
            && isset($parts['host']);
    }
}
