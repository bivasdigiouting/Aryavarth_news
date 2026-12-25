@extends('admin.layouts.app')

@section('title', 'Site settings')

@section('content')
    <div>
        <p class="text-xs font-semibold uppercase tracking-[0.2em] text-red">Admin workspace</p>
        <h1 class="mt-2 font-editorial text-4xl font-bold">Site settings</h1>
        <p class="mt-2 max-w-2xl text-sm leading-6 text-muted">Manage public contact details, branding, search metadata, AI configuration, and Search Console reporting.</p>
    </div>

    <form class="mt-8 grid gap-8" method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        <section class="grid gap-5 rounded-2xl border border-ink/10 bg-white p-6 md:grid-cols-2" aria-labelledby="branding-title">
            <div class="md:col-span-2">
                <h2 id="branding-title" class="font-editorial text-2xl font-bold">Contact and branding</h2>
                <p class="mt-1 text-sm text-muted">These details appear on the public news pages.</p>
            </div>
            <label class="grid gap-2 text-sm font-semibold md:col-span-2" for="contact_email">
                Public contact email
                <input class="rounded-xl border border-ink/20 bg-white px-4 py-3 font-normal" id="contact_email" name="contact_email" type="email" maxlength="255" required value="{{ old('contact_email', $settings['contact_email']) }}">
            </label>
            <label class="grid gap-2 text-sm font-semibold" for="logo">
                Site logo
                <input class="rounded-xl border border-ink/20 bg-white px-4 py-3 font-normal file:mr-4 file:rounded-full file:border-0 file:bg-ink file:px-4 file:py-2 file:text-sm file:font-semibold file:text-white" id="logo" name="logo" type="file" accept=".jpg,.jpeg,.png,.webp">
                <span class="text-xs font-normal text-muted">JPG, PNG, or WebP; maximum 4 MB.</span>
                @if ($settings['logo_url'])
                    <img class="mt-2 max-h-16 max-w-56 object-contain object-left" src="{{ $settings['logo_url'] }}" alt="Current site logo">
                @endif
            </label>
            <label class="grid gap-2 text-sm font-semibold" for="favicon">
                Favicon
                <input class="rounded-xl border border-ink/20 bg-white px-4 py-3 font-normal file:mr-4 file:rounded-full file:border-0 file:bg-ink file:px-4 file:py-2 file:text-sm file:font-semibold file:text-white" id="favicon" name="favicon" type="file" accept=".png,.jpg,.jpeg,.webp,.ico">
                <span class="text-xs font-normal text-muted">PNG, JPG, WebP, or ICO; maximum 1 MB.</span>
                @if ($settings['favicon_url'])
                    <img class="mt-2 size-10 object-contain" src="{{ $settings['favicon_url'] }}" alt="Current favicon">
                @endif
            </label>
        </section>

        <section class="grid gap-5 rounded-2xl border border-ink/10 bg-white p-6 md:grid-cols-2" aria-labelledby="social-video-title">
            <div class="md:col-span-2">
                <h2 id="social-video-title" class="font-editorial text-2xl font-bold">Social and video links</h2>
                <p class="mt-1 text-sm leading-6 text-muted">Set these once to show the YouTube uploads playlist in every news story and your X profile at the end of each story.</p>
            </div>
            <label class="grid gap-2 text-sm font-semibold md:col-span-2" for="youtube_playlist">
                YouTube uploads playlist URL or ID
                <input class="rounded-xl border border-ink/20 bg-white px-4 py-3 font-normal" id="youtube_playlist" name="youtube_playlist" maxlength="255" value="{{ old('youtube_playlist', $settings['youtube_playlist_id']) }}">
                <span class="text-xs font-normal text-muted">Paste a YouTube playlist URL containing <code>list=</code>, or its playlist ID. Use the channel's uploads playlist to show all channel videos. A regular channel link is not a playlist.</span>
                @error('youtube_playlist')
                    <span class="text-xs font-normal text-red">{{ $message }}</span>
                @enderror
            </label>
            <label class="grid gap-2 text-sm font-semibold md:col-span-2" for="x_profile_url">
                X profile URL
                <input class="rounded-xl border border-ink/20 bg-white px-4 py-3 font-normal" id="x_profile_url" name="x_profile_url" type="url" maxlength="255" placeholder="https://x.com/yourhandle" value="{{ old('x_profile_url', $settings['x_profile_url']) }}">
                <span class="text-xs font-normal text-muted">The profile must be on x.com or twitter.com.</span>
                @error('x_profile_url')
                    <span class="text-xs font-normal text-red">{{ $message }}</span>
                @enderror
            </label>
        </section>

        <section class="grid gap-5 rounded-2xl border border-ink/10 bg-white p-6" aria-labelledby="seo-title">
            <div>
                <h2 id="seo-title" class="font-editorial text-2xl font-bold">Default SEO</h2>
                <p class="mt-1 text-sm text-muted">Used for the homepage and as a fallback when a page has no custom SEO metadata.</p>
            </div>
            <label class="grid gap-2 text-sm font-semibold" for="seo_title">
                Default SEO title
                <input class="rounded-xl border border-ink/20 bg-white px-4 py-3 font-normal" id="seo_title" name="seo_title" maxlength="70" value="{{ old('seo_title', $settings['seo_title']) }}">
            </label>
            <label class="grid gap-2 text-sm font-semibold" for="seo_description">
                Default meta description
                <textarea class="min-h-24 rounded-xl border border-ink/20 bg-white px-4 py-3 font-normal" id="seo_description" name="seo_description" maxlength="320">{{ old('seo_description', $settings['seo_description']) }}</textarea>
            </label>
            <label class="grid gap-2 text-sm font-semibold" for="seo_keywords">
                Default meta keywords
                <textarea class="min-h-20 rounded-xl border border-ink/20 bg-white px-4 py-3 font-normal" id="seo_keywords" name="seo_keywords" maxlength="500">{{ old('seo_keywords', $settings['seo_keywords']) }}</textarea>
            </label>
        </section>

        <section class="grid gap-5 rounded-2xl border border-ink/10 bg-white p-6 md:grid-cols-2" aria-labelledby="search-console-title">
            <div class="md:col-span-2">
                <h2 id="search-console-title" class="font-editorial text-2xl font-bold">Google Search Console</h2>
                <p class="mt-1 text-sm leading-6 text-muted">Optional, read-only OAuth access for query, click, impression, and average-position reports. Credentials are encrypted where sensitive.</p>
            </div>
            <label class="grid gap-2 text-sm font-semibold" for="search_console_client_id">
                OAuth client ID
                <input class="rounded-xl border border-ink/20 bg-white px-4 py-3 font-normal" id="search_console_client_id" name="search_console_client_id" maxlength="255" value="{{ old('search_console_client_id', $settings['search_console_client_id']) }}">
            </label>
            <label class="grid gap-2 text-sm font-semibold" for="search_console_property">
                Search Console property
                <input class="rounded-xl border border-ink/20 bg-white px-4 py-3 font-normal" id="search_console_property" name="search_console_property" maxlength="255" placeholder="https://example.com/ or sc-domain:example.com" value="{{ old('search_console_property', $settings['search_console_property']) }}">
                <span class="text-xs font-normal text-muted">Use the exact URL-prefix or domain property granted to the Google account.</span>
            </label>
            <label class="grid gap-2 text-sm font-semibold md:col-span-2" for="search_console_client_secret">
                OAuth client secret
                <input class="rounded-xl border border-ink/20 bg-white px-4 py-3 font-normal" id="search_console_client_secret" name="search_console_client_secret" type="password" maxlength="4096" autocomplete="new-password" placeholder="{{ $settings['search_console_client_secret_configured'] ? 'A secret is saved; leave blank to keep it' : 'Enter the Google OAuth client secret' }}">
                @if ($settings['search_console_client_secret_configured'])
                    <span class="text-xs font-normal text-emerald-700">An encrypted client secret is saved.</span>
                @endif
            </label>
            <label class="flex items-center gap-3 text-sm font-semibold md:col-span-2">
                <input class="size-4 accent-red" type="checkbox" name="clear_search_console_client_secret" value="1">
                Clear the saved client secret and disconnect Search Console
            </label>
            <div class="grid gap-2 text-sm md:col-span-2">
                <span class="font-semibold">Authorized redirect URI</span>
                <code class="break-all rounded-lg bg-paper px-3 py-2">{{ $settings['search_console_callback_url'] }}</code>
                <span class="text-xs text-muted">Add this exact URL to the OAuth client’s authorized redirect URIs in Google Cloud Console.</span>
            </div>
            <div class="flex flex-wrap items-center gap-4 md:col-span-2">
                @if ($settings['search_console_connected'])
                    <span class="text-sm font-semibold text-emerald-700">Connected for read-only reporting.</span>
                    <a class="rounded-full bg-ink px-5 py-2.5 text-sm font-semibold text-white hover:bg-red" href="{{ route('admin.search-console.connect') }}">Reconnect</a>
                @else
                    <a class="rounded-full bg-ink px-5 py-2.5 text-sm font-semibold text-white hover:bg-red" href="{{ route('admin.search-console.connect') }}">Connect Google Search Console</a>
                @endif
                @if ($settings['search_console_last_synced_at'])
                    <span class="text-xs text-muted">Last successful sync: {{ $settings['search_console_last_synced_at'] }}</span>
                @endif
            </div>
            @error('search_console')
                <p class="text-sm text-red md:col-span-2">{{ $message }}</p>
            @enderror
        </section>

        <section class="grid gap-5 rounded-2xl border border-ink/10 bg-white p-6 md:grid-cols-2" aria-labelledby="ai-settings-title">
            <div class="md:col-span-2">
                <h2 id="ai-settings-title" class="font-editorial text-2xl font-bold">AI provider settings</h2>
                <p class="mt-1 text-sm leading-6 text-muted">API keys are encrypted before storage and are never shown again. Provider settings are saved here; AI drafting still requires a generation workflow to be connected.</p>
            </div>
            <label class="grid gap-2 text-sm font-semibold" for="ai_provider">
                Provider
                <select class="rounded-xl border border-ink/20 bg-white px-4 py-3 font-normal" id="ai_provider" name="ai_provider" required>
                    <option value="openai" @selected(old('ai_provider', $settings['ai_provider']) === 'openai')>OpenAI</option>
                    <option value="anthropic" @selected(old('ai_provider', $settings['ai_provider']) === 'anthropic')>Anthropic</option>
                    <option value="gemini" @selected(old('ai_provider', $settings['ai_provider']) === 'gemini')>Google Gemini</option>
                    <option value="openai_compatible" @selected(old('ai_provider', $settings['ai_provider']) === 'openai_compatible')>OpenAI-compatible endpoint</option>
                </select>
            </label>
            <label class="grid gap-2 text-sm font-semibold" for="ai_model">
                Model identifier
                <input class="rounded-xl border border-ink/20 bg-white px-4 py-3 font-normal" id="ai_model" name="ai_model" maxlength="120" required value="{{ old('ai_model', $settings['ai_model']) }}">
            </label>
            <label class="grid gap-2 text-sm font-semibold md:col-span-2" for="ai_base_url">
                API base URL
                <input class="rounded-xl border border-ink/20 bg-white px-4 py-3 font-normal" id="ai_base_url" name="ai_base_url" type="url" maxlength="255" required value="{{ old('ai_base_url', $settings['ai_base_url']) }}">
                <span class="text-xs font-normal text-muted">Set the endpoint required by your provider. This value is stored but no API request is made by this settings page.</span>
            </label>
            <label class="grid gap-2 text-sm font-semibold md:col-span-2" for="ai_api_key">
                API key
                <input class="rounded-xl border border-ink/20 bg-white px-4 py-3 font-normal" id="ai_api_key" name="ai_api_key" type="password" maxlength="4096" autocomplete="new-password" placeholder="{{ $settings['ai_api_key_configured'] ? 'A key is saved; leave blank to keep it' : 'Enter the provider API key' }}">
                @if ($settings['ai_api_key_configured'])
                    <span class="text-xs font-normal text-emerald-700">An encrypted API key is currently saved.</span>
                @endif
            </label>
            <label class="flex items-center gap-3 text-sm font-semibold md:col-span-2">
                <input class="size-4 accent-red" type="checkbox" name="clear_ai_api_key" value="1">
                Remove the saved API key
            </label>
            <label class="flex items-center gap-3 text-sm font-semibold md:col-span-2">
                <input type="hidden" name="ai_enabled" value="0">
                <input class="size-4 accent-red" type="checkbox" name="ai_enabled" value="1" @checked(old('ai_enabled', $settings['ai_enabled']))>
                Enable AI configuration
            </label>
            <label class="grid gap-2 text-sm font-semibold" for="ai_max_tokens">
                Maximum output tokens
                <input class="rounded-xl border border-ink/20 bg-white px-4 py-3 font-normal" id="ai_max_tokens" name="ai_max_tokens" type="number" min="128" max="16384" required value="{{ old('ai_max_tokens', $settings['ai_max_tokens']) }}">
            </label>
            <label class="grid gap-2 text-sm font-semibold" for="ai_temperature">
                Temperature (0–2)
                <input class="rounded-xl border border-ink/20 bg-white px-4 py-3 font-normal" id="ai_temperature" name="ai_temperature" type="number" min="0" max="2" step="0.1" required value="{{ old('ai_temperature', $settings['ai_temperature']) }}">
            </label>
            <label class="grid gap-2 text-sm font-semibold md:col-span-2" for="ai_system_prompt">
                Editorial system instructions
                <textarea class="min-h-28 rounded-xl border border-ink/20 bg-white px-4 py-3 font-normal" id="ai_system_prompt" name="ai_system_prompt" maxlength="2000">{{ old('ai_system_prompt', $settings['ai_system_prompt']) }}</textarea>
            </label>
        </section>

        <section class="grid gap-5 rounded-3xl border border-line bg-white/80 p-6 md:grid-cols-2" aria-labelledby="adsense-title">
            <div class="md:col-span-2">
                <h2 id="adsense-title" class="font-editorial text-2xl font-bold">Google AdSense</h2>
                <p class="mt-1 text-sm text-muted">Connect your Google AdSense publisher account to enable Auto Ads, ad slots, and automatic <code>/ads.txt</code> verification.</p>
            </div>
            <label class="flex items-center gap-3 text-sm font-semibold md:col-span-2" for="adsense_enabled">
                <input type="hidden" name="adsense_enabled" value="0">
                <input class="h-4 w-4 rounded border-ink/30" id="adsense_enabled" name="adsense_enabled" type="checkbox" value="1" @checked(old('adsense_enabled', $settings['adsense_enabled']))>
                Enable Google AdSense on public pages
            </label>
            <label class="grid gap-2 text-sm font-semibold md:col-span-2" for="adsense_client_id">
                Publisher / Client ID
                <input class="rounded-xl border border-ink/20 bg-white px-4 py-3 font-normal" id="adsense_client_id" name="adsense_client_id" type="text" maxlength="40" placeholder="ca-pub-1234567890123456" value="{{ old('adsense_client_id', $settings['adsense_client_id']) }}">
                @error('adsense_client_id')
                    <span class="text-xs font-normal text-red">{{ $message }}</span>
                @enderror
            </label>
            <label class="grid gap-2 text-sm font-semibold" for="adsense_slot_header">
                Header / Banner Ad Slot ID (optional)
                <input class="rounded-xl border border-ink/20 bg-white px-4 py-3 font-normal" id="adsense_slot_header" name="adsense_slot_header" type="text" maxlength="30" placeholder="1234567890" value="{{ old('adsense_slot_header', $settings['adsense_slot_header']) }}">
                @error('adsense_slot_header')
                    <span class="text-xs font-normal text-red">{{ $message }}</span>
                @enderror
            </label>
            <label class="grid gap-2 text-sm font-semibold" for="adsense_slot_in_article">
                In-Article Ad Slot ID (optional)
                <input class="rounded-xl border border-ink/20 bg-white px-4 py-3 font-normal" id="adsense_slot_in_article" name="adsense_slot_in_article" type="text" maxlength="30" placeholder="1234567890" value="{{ old('adsense_slot_in_article', $settings['adsense_slot_in_article']) }}">
                @error('adsense_slot_in_article')
                    <span class="text-xs font-normal text-red">{{ $message }}</span>
                @enderror
            </label>
            <label class="grid gap-2 text-sm font-semibold" for="adsense_slot_sidebar">
                Sidebar Ad Slot ID (optional)
                <input class="rounded-xl border border-ink/20 bg-white px-4 py-3 font-normal" id="adsense_slot_sidebar" name="adsense_slot_sidebar" type="text" maxlength="30" placeholder="1234567890" value="{{ old('adsense_slot_sidebar', $settings['adsense_slot_sidebar']) }}">
                @error('adsense_slot_sidebar')
                    <span class="text-xs font-normal text-red">{{ $message }}</span>
                @enderror
            </label>
        </section>

        <section class="grid gap-5 rounded-3xl border border-line bg-white/80 p-6 md:grid-cols-2" aria-labelledby="social-links-title">
            <div class="md:col-span-2">
                <h2 id="social-links-title" class="font-editorial text-2xl font-bold">Social Media Links</h2>
                <p class="mt-1 text-sm text-muted">Add your social media URLs to display them in the sidebar and footer.</p>
            </div>
            <label class="grid gap-2 text-sm font-semibold" for="facebook_url">
                Facebook URL
                <input class="rounded-xl border border-ink/20 bg-white px-4 py-3 font-normal" id="facebook_url" name="facebook_url" type="url" maxlength="255" placeholder="https://facebook.com/yourpage" value="{{ old('facebook_url', $settings['facebook_url'] ?? '') }}">
            </label>
            <label class="grid gap-2 text-sm font-semibold" for="instagram_url">
                Instagram URL
                <input class="rounded-xl border border-ink/20 bg-white px-4 py-3 font-normal" id="instagram_url" name="instagram_url" type="url" maxlength="255" placeholder="https://instagram.com/yourhandle" value="{{ old('instagram_url', $settings['instagram_url'] ?? '') }}">
            </label>
            <label class="grid gap-2 text-sm font-semibold" for="youtube_url">
                YouTube URL
                <input class="rounded-xl border border-ink/20 bg-white px-4 py-3 font-normal" id="youtube_url" name="youtube_url" type="url" maxlength="255" placeholder="https://youtube.com/@yourchannel" value="{{ old('youtube_url', $settings['youtube_url'] ?? '') }}">
            </label>
            <label class="grid gap-2 text-sm font-semibold" for="linkedin_url">
                LinkedIn URL
                <input class="rounded-xl border border-ink/20 bg-white px-4 py-3 font-normal" id="linkedin_url" name="linkedin_url" type="url" maxlength="255" placeholder="https://linkedin.com/company/yourpage" value="{{ old('linkedin_url', $settings['linkedin_url'] ?? '') }}">
            </label>
            <label class="grid gap-2 text-sm font-semibold" for="telegram_url">
                Telegram URL
                <input class="rounded-xl border border-ink/20 bg-white px-4 py-3 font-normal" id="telegram_url" name="telegram_url" type="url" maxlength="255" placeholder="https://t.me/yourchannel" value="{{ old('telegram_url', $settings['telegram_url'] ?? '') }}">
            </label>
        </section>

        <section class="grid gap-5 rounded-3xl border border-line bg-white/80 p-6" aria-labelledby="dynamic-pages-title">
            <div>
                <h2 id="dynamic-pages-title" class="font-editorial text-2xl font-bold">Dynamic Pages Content</h2>
                <p class="mt-1 text-sm text-muted">Edit the content for Contact Us, About CMD, and Our Team pages (HTML or plain text).</p>
            </div>
            <label class="grid gap-2 text-sm font-semibold" for="contact_us_content">
                Contact Us Page Content
                <textarea class="min-h-28 rounded-xl border border-ink/20 bg-white px-4 py-3 font-normal" id="contact_us_content" name="contact_us_content" maxlength="20000">{{ old('contact_us_content', $settings['contact_us_content'] ?? '') }}</textarea>
            </label>
            <label class="grid gap-2 text-sm font-semibold" for="about_cmd_content">
                About CMD Page Content
                <textarea class="min-h-28 rounded-xl border border-ink/20 bg-white px-4 py-3 font-normal" id="about_cmd_content" name="about_cmd_content" maxlength="20000">{{ old('about_cmd_content', $settings['about_cmd_content'] ?? '') }}</textarea>
            </label>
            <label class="grid gap-2 text-sm font-semibold" for="our_team_content">
                Our Team Page Content
                <textarea class="min-h-28 rounded-xl border border-ink/20 bg-white px-4 py-3 font-normal" id="our_team_content" name="our_team_content" maxlength="20000">{{ old('our_team_content', $settings['our_team_content'] ?? '') }}</textarea>
            </label>
            <label class="grid gap-2 text-sm font-semibold" for="business_links">
                Other Business Websites (one per line: <code>Site Name | https://example.com</code>)
                <textarea class="min-h-24 rounded-xl border border-ink/20 bg-white px-4 py-3 font-normal" id="business_links" name="business_links" maxlength="5000" placeholder="Our Store | https://store.example.com">{{ old('business_links', $settings['business_links'] ?? '') }}</textarea>
            </label>
        </section>

        <div>
            <button class="rounded-full bg-ink px-6 py-3 text-sm font-semibold text-paper hover:bg-red" type="submit">Save settings</button>
        </div>
    </form>
@endsection
