@php
    $siteSettings = $siteSettings ?? \App\Support\SiteSettings::forPublicSite();
    $allCategories = $allCategories ?? \App\Models\Category::query()
        ->where('is_active', true)
        ->orderBy('sort_order')
        ->orderBy('name')
        ->get(['id', 'name', 'slug', 'show_in_menu']);
    $navCategories = $navCategories ?? $allCategories->where('show_in_menu', true)->take(10);
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @if ($siteSettings['favicon_url'])
        <link rel="icon" href="{{ $siteSettings['favicon_url'] }}">
    @endif
    <meta name="description" content="@yield('meta_description', $siteSettings['seo_description'])">
    @if ($siteSettings['seo_keywords'] !== '')
        <meta name="keywords" content="{{ $siteSettings['seo_keywords'] }}">
    @endif
    <title>@yield('title', $siteSettings['seo_title'])</title>
    @fonts
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
    <x-adsense-head />
    <style>
        html { font-size: 18px; }
    </style>
</head>
<body class="min-h-screen bg-[#fcfcfc] font-sans text-[#1a1a1a] antialiased">
    {{-- Top Masthead --}}
    <header class="border-b border-[#e5e5e5] bg-white">
        <div class="mx-auto grid max-w-[1320px] grid-cols-[auto_1fr_auto] items-center gap-3 px-4 py-3">
            {{-- Left: Menu, Date, Today's Paper & Live Weather --}}
            <div class="flex items-center gap-4">
                <button type="button" id="ie-menu-toggle" class="rounded p-1.5 text-[#1a1a1a] hover:bg-black/5" aria-label="Open sections menu">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>
                <div class="hidden text-xs leading-tight sm:block">
                    <p class="text-[#666]">{{ now()->format('D, d F Y') }}</p>
                    <a href="{{ route('epaper.index') }}" class="font-bold text-[#1a1a1a] hover:text-[#b91c1c]">Today's Paper</a>
                </div>
                <div class="hidden border-l border-[#e5e5e5] pl-3 text-xs md:flex md:items-center md:gap-1.5" id="ticker-weather">
                    <span class="inline-block h-3 w-20 animate-pulse rounded bg-[#e5e5e5]" id="weather-skeleton"></span>
                    <span class="hidden items-center gap-1 font-medium" id="weather-content">
                        <span id="weather-icon" aria-hidden="true">🌤️</span>
                        <span id="weather-city" class="font-bold text-[#111]">New Delhi</span>
                        <span id="weather-temp" class="text-[#555]">--°C</span>
                    </span>
                </div>
            </div>

            {{-- Center: Brand Masthead --}}
            <a href="{{ route('home') }}" class="flex flex-col items-center text-center">
                @if ($siteSettings['logo_url'])
                    <img class="max-h-11 max-w-[240px] object-contain" src="{{ $siteSettings['logo_url'] }}" alt="{{ $siteSettings['seo_title'] }}">
                @else
                    <span class="font-editorial text-3xl font-black tracking-tight text-[#111] sm:text-5xl">The Aryavarth Express</span>
                @endif
                <!-- <span class="mt-0.5 text-[10px] font-semibold uppercase tracking-[0.22em] text-[#555]">Journalism of Courage</span> -->
            </a>

            {{-- Right: Sensex/Nifty (with USD/INR below) + ePaper CTA & Login --}}
            <div class="flex items-center gap-4">
                <div class="hidden flex-col items-end border-r border-[#e5e5e5] pr-4 text-xs leading-tight lg:flex">
                    <div class="flex items-center gap-3">
                        <div class="flex items-center gap-1" id="ticker-sensex">
                            <span class="font-bold text-[#111]">SENSEX</span>
                            <span id="sensex-val" class="font-medium text-[#333]">--</span>
                            <span id="sensex-chg" class="font-semibold"></span>
                        </div>
                        <div class="flex items-center gap-1" id="ticker-nifty">
                            <span class="font-bold text-[#111]">NIFTY</span>
                            <span id="nifty-val" class="font-medium text-[#333]">--</span>
                            <span id="nifty-chg" class="font-semibold"></span>
                        </div>
                    </div>
                    <div class="mt-0.5 flex items-center gap-1 text-[10px] text-[#555]" id="ticker-usd">
                        <span class="font-bold text-[#111]">1 USD</span>
                        <span id="usd-inr-val" class="font-medium text-[#333]">= ₹--</span>
                    </div>
                </div>
                <a href="{{ route('epaper.index') }}" class="rounded-full bg-[#facc15] px-4 py-1.5 text-xs font-bold uppercase tracking-wide text-[#111] transition hover:bg-[#eab308]">
                    ePaper
                </a>
                @auth
                    <a href="{{ route('home') }}" class="hidden text-xs font-bold uppercase tracking-wide text-[#111] hover:text-[#b91c1c] sm:inline-flex sm:items-center sm:gap-1">
                        <span>{{ auth()->user()->name }}</span>
                    </a>
                    <form method="POST" action="{{ route('logout') }}" class="inline">
                        @csrf
                        <button type="submit" class="text-xs font-semibold text-[#555] hover:text-[#b91c1c]">Logout</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="inline-flex items-center gap-1.5 text-xs font-bold uppercase tracking-wide text-[#111] hover:text-[#b91c1c]">
                        <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 9a3 3 0 100-6 3 3 0 000 6zm-7 9a7 7 0 1114 0H3z" clip-rule="evenodd"/></svg>
                        <span class="hidden sm:inline">Login</span>
                    </a>
                @endauth
            </div>
        </div>

        {{-- Horizontal Category Navigation --}}
        <nav class="border-t border-[#e5e5e5] bg-white" aria-label="Primary sections">
            <div class="mx-auto flex max-w-[1320px] items-center gap-5 overflow-x-auto px-4 py-2.5 text-sm font-bold whitespace-nowrap">
                <a href="{{ route('home') }}" class="{{ request()->routeIs('home') ? 'text-[#b91c1c]' : 'text-[#1a1a1a] hover:text-[#b91c1c]' }}">Home</a>
                <a href="{{ route('epaper.index') }}" class="{{ request()->routeIs('epaper.*') ? 'text-[#b91c1c]' : 'text-[#1a1a1a] hover:text-[#b91c1c]' }}">ePaper</a>
                <a href="{{ route('pages.cartoon') }}" class="{{ request()->routeIs('pages.cartoon') ? 'text-[#b91c1c]' : 'text-[#1a1a1a] hover:text-[#b91c1c]' }}">Cartoon</a>
                <a href="{{ route('stories.index') }}" class="{{ request()->routeIs('stories.*') ? 'text-[#b91c1c]' : 'text-[#1a1a1a] hover:text-[#b91c1c]' }}">Stories</a>
                @foreach ($navCategories as $navCat)
                    <a href="{{ route('news.category', $navCat) }}" class="{{ request()->is('category/'.$navCat->slug) ? 'text-[#b91c1c]' : 'text-[#1a1a1a] hover:text-[#b91c1c]' }}">
                        {{ $navCat->name }}
                    </a>
                @endforeach
            </div>
        </nav>
        <x-live-ticker />
    </header>

    {{-- Slide-out Sections Drawer --}}
    <div id="ie-drawer" class="fixed inset-0 z-50 hidden bg-black/50" aria-hidden="true">
        <div class="h-full w-72 overflow-y-auto bg-white p-6 shadow-xl">
            <div class="flex items-center justify-between border-b border-[#e5e5e5] pb-4">
                <span class="font-editorial text-lg font-bold">Sections</span>
                <button type="button" id="ie-drawer-close" class="rounded p-1 text-[#555] hover:bg-black/5" aria-label="Close menu">&times;</button>
            </div>
            <div class="mt-4 grid gap-2 text-sm font-semibold">
                <details class="group rounded-lg border border-[#e5e5e5] bg-[#fafafa] px-3 py-2">
                    <summary class="flex cursor-pointer list-none items-center justify-between font-bold text-[#111]">
                        <span class="flex items-center gap-2">
                            <svg class="h-4 w-4 text-[#b91c1c]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 10h16M4 14h16M4 18h16"/></svg>
                            Categories
                        </span>
                        <span class="text-xs text-[#666] transition group-open:rotate-180">▼</span>
                    </summary>
                    <ul class="mt-2 grid gap-1.5 border-t border-[#e5e5e5] pt-2">
                        @foreach ($allCategories as $catItem)
                            <li><a href="{{ route('news.category', $catItem) }}" class="block py-1 hover:text-[#b91c1c]">{{ $catItem->name }}</a></li>
                        @endforeach
                    </ul>
                </details>
                <a href="{{ route('home') }}" class="flex items-center gap-2.5 rounded px-2 py-1.5 hover:bg-[#f5f5f5] hover:text-[#b91c1c]">
                    <svg class="h-4 w-4 text-[#666]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                    Home
                </a>
                <a href="{{ route('epaper.index') }}" class="flex items-center gap-2.5 rounded px-2 py-1.5 hover:bg-[#f5f5f5] hover:text-[#b91c1c]">
                    <svg class="h-4 w-4 text-[#666]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z"/></svg>
                    Today's ePaper
                </a>
            </div>
            <p class="mt-6 text-xs font-bold uppercase tracking-wider text-[#888]">About &amp; Info</p>
            <ul class="mt-2 grid gap-1 text-sm font-semibold">
                <li>
                    <a href="{{ route('pages.contact') }}" class="flex items-center gap-2.5 rounded px-2 py-1.5 hover:bg-[#f5f5f5] hover:text-[#b91c1c]">
                        <svg class="h-4 w-4 text-[#666]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                        Contact Us
                    </a>
                </li>
                <li>
                    <a href="{{ route('pages.about-cmd') }}" class="flex items-center gap-2.5 rounded px-2 py-1.5 hover:bg-[#f5f5f5] hover:text-[#b91c1c]">
                        <svg class="h-4 w-4 text-[#666]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                        About CMD
                    </a>
                </li>
                <li>
                    <a href="{{ route('pages.our-team') }}" class="flex items-center gap-2.5 rounded px-2 py-1.5 hover:bg-[#f5f5f5] hover:text-[#b91c1c]">
                        <svg class="h-4 w-4 text-[#666]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        Our Team
                    </a>
                </li>
                <li>
                    <a href="{{ route('pages.privacy') }}" class="flex items-center gap-2.5 rounded px-2 py-1.5 hover:bg-[#f5f5f5] hover:text-[#b91c1c]">
                        <svg class="h-4 w-4 text-[#666]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                        Privacy Policy
                    </a>
                </li>
            </ul>
            @php
                $businessLinks = collect(preg_split('/\r\n|\r|\n/', (string) ($siteSettings['business_links'] ?? '')))
                    ->map(function ($line) {
                        $parts = array_map('trim', explode('|', $line, 2));
                        if (count($parts) === 2 && filter_var($parts[1], FILTER_VALIDATE_URL)) {
                            return ['label' => $parts[0], 'url' => $parts[1]];
                        }
                        return null;
                    })
                    ->filter();
            @endphp
            @if ($businessLinks->isNotEmpty())
                <p class="mt-6 text-xs font-bold uppercase tracking-wider text-[#888]">Our Network</p>
                <ul class="mt-2 grid gap-1 text-sm font-semibold">
                    @foreach ($businessLinks as $bLink)
                        <li>
                            <a href="{{ $bLink['url'] }}" target="_blank" rel="noopener noreferrer" class="flex items-center gap-2.5 rounded px-2 py-1.5 hover:bg-[#f5f5f5] hover:text-[#b91c1c]">
                                <svg class="h-4 w-4 text-[#666]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                                {{ $bLink['label'] }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
            @php
                $socialPlatforms = [
                    'facebook_url' => ['label' => 'Facebook', 'svg' => '<path d="M18 2h-3a5 5 0 00-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 011-1h3z"/>'],
                    'instagram_url' => ['label' => 'Instagram', 'svg' => '<rect width="20" height="20" x="2" y="2" rx="5" ry="5"/><path d="M16 11.37A4 4 0 1112.63 8 4 4 0 0116 11.37zm1.5-4.87h.01"/>'],
                    'youtube_url' => ['label' => 'YouTube', 'svg' => '<path d="M22.54 6.42a2.78 2.78 0 00-1.94-2C18.88 4 12 4 12 4s-6.88 0-8.6.46a2.78 2.78 0 00-1.94 2A29 29 0 001 11.75a29 29 0 00.46 5.33A2.78 2.78 0 003.4 19c1.72.46 8.6.46 8.6.46s6.88 0 8.6-.46a2.78 2.78 0 001.94-2 29 29 0 00.46-5.25 29 29 0 00-.46-5.33z"/><polygon points="9.75 15.02 15.5 11.75 9.75 8.48 9.75 15.02"/>'],
                    'x_profile_url' => ['label' => 'X', 'svg' => '<path d="M4 4l11.733 16h4.267l-11.733-16zM4 20l6.768-6.768m2.46-2.46L20 4"/>'],
                    'linkedin_url' => ['label' => 'LinkedIn', 'svg' => '<path d="M16 8a6 6 0 016 6v7h-4v-7a2 2 0 00-2-2 2 2 0 00-2 2v7h-4v-7a6 6 0 016-6zM2 9h4v12H2z"/><circle cx="4" cy="4" r="2"/>'],
                    'telegram_url' => ['label' => 'Telegram', 'svg' => '<path d="M22 2L11 13M22 2l-7 20-4-9-9-4 20-7z"/>'],
                ];
                $activeSocials = collect($socialPlatforms)->filter(fn ($item, $key) => !empty($siteSettings[$key]));
            @endphp
            @if ($activeSocials->isNotEmpty())
                <p class="mt-6 text-xs font-bold uppercase tracking-wider text-[#888]">Follow Us</p>
                <div class="mt-2 flex flex-wrap gap-2">
                    @foreach ($activeSocials as $socialKey => $social)
                        <a href="{{ $siteSettings[$socialKey] }}" target="_blank" rel="noopener noreferrer" title="{{ $social['label'] }}" class="inline-flex items-center gap-1.5 rounded-full border border-[#e5e5e5] px-3 py-1.5 text-xs font-semibold text-[#111] hover:border-[#b91c1c] hover:text-[#b91c1c]">
                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">{!! $social['svg'] !!}</svg>
                            <span>{{ $social['label'] }}</span>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    {{-- Top Leaderboard Advertisement --}}
    @if (!empty($siteSettings['adsense_enabled']) && !empty($siteSettings['adsense_slot_header']))
        <div class="border-b border-[#e5e5e5] bg-[#f4f4f4] py-3">
            <div class="mx-auto max-w-[1320px] px-4 text-center">
                <p class="mb-1 text-[10px] font-semibold uppercase tracking-[0.2em] text-[#888]">Advertisement</p>
                <x-adsense-slot :slot="$siteSettings['adsense_slot_header']" format="horizontal" class="my-0 text-center" />
            </div>
        </div>
    @endif

    <main>
        @yield('content')
    </main>

    {{-- Editorial Footer --}}
    <footer class="mt-12 border-t-4 border-[#111] bg-[#141414] text-[#d4d4d4]">
        <div class="mx-auto max-w-[1320px] px-4 py-10">
            <div class="grid gap-8 border-b border-white/10 pb-8 md:grid-cols-4">
                <div class="md:col-span-2">
                    <p class="font-editorial text-2xl font-bold text-white">{{ $siteSettings['seo_title'] }}</p>
                    <p class="mt-2 max-w-md text-sm leading-6 text-[#a3a3a3]">{{ $siteSettings['seo_description'] }}</p>
                    <p class="mt-3 text-xs text-[#a3a3a3]">Contact: <a href="mailto:{{ $siteSettings['contact_email'] }}" class="text-white hover:underline">{{ $siteSettings['contact_email'] }}</a></p>
                </div>
                <div>
                    <h3 class="text-xs font-bold uppercase tracking-[0.18em] text-white">Sections</h3>
                    <ul class="mt-3 grid grid-cols-2 gap-2 text-xs">
                        @foreach ($navCategories->take(10) as $navCat)
                            <li><a href="{{ route('news.category', $navCat) }}" class="hover:text-white">{{ $navCat->name }}</a></li>
                        @endforeach
                    </ul>
                </div>
                <div>
                    <h3 class="text-xs font-bold uppercase tracking-[0.18em] text-white">Company &amp; Social</h3>
                    <ul class="mt-3 grid gap-2 text-xs">
                        <li><a href="{{ route('epaper.index') }}" class="hover:text-white">Today's ePaper</a></li>
                        <li><a href="{{ route('pages.contact') }}" class="hover:text-white">Contact Us</a></li>
                        <li><a href="{{ route('pages.about-cmd') }}" class="hover:text-white">About CMD</a></li>
                        <li><a href="{{ route('pages.our-team') }}" class="hover:text-white">Our Team</a></li>
                        <li><a href="{{ route('pages.privacy') }}" class="hover:text-white">Privacy Policy</a></li>
                        @foreach ($activeSocials ?? [] as $socialKey => $social)
                            <li>
                                <a href="{{ $siteSettings[$socialKey] }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-2 hover:text-white">
                                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">{!! $social['svg'] !!}</svg>
                                    <span>{{ $social['label'] }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
            <div class="mt-6 flex flex-wrap items-center justify-between gap-4 text-xs text-[#888]">
                <span>&copy; {{ now()->year }} {{ $siteSettings['seo_title'] }}. All rights reserved.</span>
                <span>Independent Journalism</span>
            </div>
        </div>
    </footer>

    <script>
        (function () {
            const toggle = document.getElementById('ie-menu-toggle');
            const drawer = document.getElementById('ie-drawer');
            const close = document.getElementById('ie-drawer-close');
            if (!toggle || !drawer) return;
            toggle.addEventListener('click', () => drawer.classList.remove('hidden'));
            close?.addEventListener('click', () => drawer.classList.add('hidden'));
            drawer.addEventListener('click', (e) => {
                if (e.target === drawer) drawer.classList.add('hidden');
            });
        })();
    </script>
</body>
</html>
