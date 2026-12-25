<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Storage;

class SiteSettings
{
    /**
     * @return array{
     *     contact_email: string,
     *     logo_url: ?string,
     *     favicon_url: ?string,
     *     seo_title: string,
     *     seo_description: string,
     *     seo_keywords: string,
     *     youtube_playlist_embed_url: ?string,
     *     youtube_playlist_url: ?string,
     *     x_profile_url: ?string
     * }
     */
    public static function forPublicSite(): array
    {
        $settings = Setting::getGroup('site');
        $logoPath = $settings['site.logo_path'] ?? null;
        $faviconPath = $settings['site.favicon_path'] ?? null;
        $youtubePlaylistId = self::youtubePlaylistId($settings['site.youtube_playlist_id'] ?? null);

        return [
            'contact_email' => $settings['site.contact_email'] ?? 'hello@aryavarth.news',
            'logo_url' => is_string($logoPath) && $logoPath !== '' ? Storage::disk('public')->url($logoPath) : null,
            'favicon_url' => is_string($faviconPath) && $faviconPath !== '' ? Storage::disk('public')->url($faviconPath) : null,
            'seo_title' => $settings['site.seo_title'] ?? 'The Aryavarth Express',
            'seo_description' => $settings['site.seo_description'] ?? 'Independent journalism from The Aryavarth Express.',
            'seo_keywords' => $settings['site.seo_keywords'] ?? '',
            'youtube_playlist_embed_url' => $youtubePlaylistId !== null
                ? 'https://www.youtube-nocookie.com/embed/videoseries?list='.rawurlencode($youtubePlaylistId).'&rel=0'
                : null,
            'youtube_playlist_url' => $youtubePlaylistId !== null
                ? 'https://www.youtube.com/playlist?list='.rawurlencode($youtubePlaylistId)
                : null,
            'x_profile_url' => self::xProfileUrl($settings['site.x_profile_url'] ?? null),
            'facebook_url' => $settings['site.facebook_url'] ?? null,
            'instagram_url' => $settings['site.instagram_url'] ?? null,
            'youtube_url' => $settings['site.youtube_url'] ?? null,
            'linkedin_url' => $settings['site.linkedin_url'] ?? null,
            'telegram_url' => $settings['site.telegram_url'] ?? null,
            'contact_us_content' => $settings['site.contact_us_content'] ?? '',
            'about_cmd_content' => $settings['site.about_cmd_content'] ?? '',
            'our_team_content' => $settings['site.our_team_content'] ?? '',
            'business_links' => $settings['site.business_links'] ?? '',
            'adsense_enabled' => filter_var($settings['site.adsense_enabled'] ?? false, FILTER_VALIDATE_BOOLEAN),
            'adsense_client_id' => self::adsenseClientId($settings['site.adsense_client_id'] ?? null),
            'adsense_slot_header' => self::adsenseSlotId($settings['site.adsense_slot_header'] ?? null),
            'adsense_slot_in_article' => self::adsenseSlotId($settings['site.adsense_slot_in_article'] ?? null),
            'adsense_slot_sidebar' => self::adsenseSlotId($settings['site.adsense_slot_sidebar'] ?? null),
        ];
    }

    public static function adsenseClientId(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);

        return preg_match('/\Aca-pub-\d{10,20}\z/', $value) === 1 ? $value : null;
    }

    public static function adsenseSlotId(mixed $value): ?string
    {
        if (! is_string($value) && ! is_int($value)) {
            return null;
        }

        $value = trim((string) $value);

        return preg_match('/\A\d{6,20}\z/', $value) === 1 ? $value : null;
    }

    public static function youtubePlaylistId(mixed $value): ?string
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        $value = trim($value);

        if (preg_match('/\A[A-Za-z0-9_-]{10,64}\z/', $value) === 1) {
            return $value;
        }

        $url = parse_url($value);

        if (
            ! is_array($url)
            || strtolower($url['scheme'] ?? '') !== 'https'
            || ! in_array(strtolower($url['host'] ?? ''), ['youtube.com', 'www.youtube.com', 'm.youtube.com'], true)
            || ($url['path'] ?? '') !== '/playlist'
        ) {
            return null;
        }

        parse_str($url['query'] ?? '', $query);
        $playlistId = $query['list'] ?? null;

        return is_string($playlistId) && preg_match('/\A[A-Za-z0-9_-]{10,64}\z/', $playlistId) === 1
            ? $playlistId
            : null;
    }

    public static function xProfileUrl(mixed $value): ?string
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        $value = trim($value);
        $url = parse_url($value);

        if (
            ! is_array($url)
            || strtolower($url['scheme'] ?? '') !== 'https'
            || ! in_array(strtolower($url['host'] ?? ''), ['x.com', 'www.x.com', 'twitter.com', 'www.twitter.com'], true)
            || preg_match('/\A\/@?[A-Za-z0-9_]{1,15}\/?\z/', $url['path'] ?? '') !== 1
            || isset($url['query'])
            || isset($url['fragment'])
        ) {
            return null;
        }

        return $value;
    }
}
