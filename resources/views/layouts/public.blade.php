@php
    $siteSettings = $siteSettings ?? \App\Support\SiteSettings::forPublicSite();
    $navCategories = $navCategories ?? \App\Models\Category::query()
        ->where('is_active', true)
        ->where('show_in_menu', true)
        ->orderBy('sort_order')
        ->orderBy('name')
        ->limit(10)
        ->get(['id', 'name', 'slug']);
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
</head>
<body class="min-h-screen bg-[#fcfcfc] font-sans text-[#1a1a1a] antialiased">
    {{-- Top Masthead --}}
    <header class="border-b border-[#e5e5e5] bg-white">
        <div class="mx-auto flex max-w-[1320px] items-center justify-between gap-4 px-4 py-3">
            {{-- Left: Menu, Search, Date & Today's Paper --}}
            <div class="flex items-center gap-4">
                <button type="button" id="ie-menu-toggle" class="rounded p-1.5 text-[#1a1a1a] hover:bg-black/5" aria-label="Open sections menu">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>
                <div class="hidden text-xs leading-tight sm:block">
                    <p class="text-[#666]">{{ now()->format('D, d F Y') }}</p>
                    <a href="{{ route('epaper.index') }}" class="font-bold text-[#1a1a1a] hover:text-[#b91c1c]">Today's Paper</a>
                </div>
            </div>

            {{-- Center: Brand Masthead --}}
            <a href="{{ route('home') }}" class="flex flex-col items-center text-center">
                @if ($siteSettings['logo_url'])
                    <img class="max-h-11 max-w-[240px] object-contain" src="{{ $siteSettings['logo_url'] }}" alt="{{ $siteSettings['seo_title'] }}">
                @else
                    <span class="font-editorial text-2xl font-black tracking-tight text-[#111] sm:text-4xl">The Aryavarth Express</span>
                @endif
                <span class="mt-0.5 text-[10px] font-semibold uppercase tracking-[0.22em] text-[#555]">Journalism of Courage</span>
            </a>

            {{-- Right: ePaper CTA & Login --}}
            <div class="flex items-center gap-3">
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
            <div class="mx-auto flex max-w-[1320px] items-center gap-5 overflow-x-auto px-4 py-2.5 text-[13px] font-bold whitespace-nowrap">
                <a href="{{ route('home') }}" class="{{ request()->routeIs('home') ? 'text-[#b91c1c]' : 'text-[#1a1a1a] hover:text-[#b91c1c]' }}">Home</a>
                <a href="{{ route('epaper.index') }}" class="{{ request()->routeIs('epaper.*') ? 'text-[#b91c1c]' : 'text-[#1a1a1a] hover:text-[#b91c1c]' }}">ePaper</a>
                @foreach ($navCategories as $navCat)
                    <a href="{{ route('news.category', $navCat) }}" class="{{ request()->is('category/'.$navCat->slug) ? 'text-[#b91c1c]' : 'text-[#1a1a1a] hover:text-[#b91c1c]' }}">
                        {{ $navCat->name }}
                    </a>
                @endforeach
            </div>
        </nav>
    </header>

    {{-- Slide-out Sections Drawer --}}
    <div id="ie-drawer" class="fixed inset-0 z-50 hidden bg-black/50" aria-hidden="true">
        <div class="h-full w-72 overflow-y-auto bg-white p-6 shadow-xl">
            <div class="flex items-center justify-between border-b border-[#e5e5e5] pb-4">
                <span class="font-editorial text-lg font-bold">Sections</span>
                <button type="button" id="ie-drawer-close" class="rounded p-1 text-[#555] hover:bg-black/5" aria-label="Close menu">&times;</button>
            </div>
            <ul class="mt-4 grid gap-2.5 text-sm font-semibold">
                <li><a href="{{ route('home') }}" class="block py-1 hover:text-[#b91c1c]">Home</a></li>
                <li><a href="{{ route('epaper.index') }}" class="block py-1 hover:text-[#b91c1c]">Today's ePaper</a></li>
                @foreach ($navCategories as $navCat)
                    <li><a href="{{ route('news.category', $navCat) }}" class="block py-1 hover:text-[#b91c1c]">{{ $navCat->name }}</a></li>
                @endforeach
            </ul>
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
                    <h3 class="text-xs font-bold uppercase tracking-[0.18em] text-white">Editions &amp; Social</h3>
                    <ul class="mt-3 grid gap-2 text-xs">
                        <li><a href="{{ route('epaper.index') }}" class="hover:text-white">Today's ePaper</a></li>
                        @if ($siteSettings['x_profile_url'])
                            <li><a href="{{ $siteSettings['x_profile_url'] }}" target="_blank" rel="noopener noreferrer" class="hover:text-white">Follow on X</a></li>
                        @endif
                        @if ($siteSettings['youtube_playlist_url'])
                            <li><a href="{{ $siteSettings['youtube_playlist_url'] }}" target="_blank" rel="noopener noreferrer" class="hover:text-white">YouTube Channel</a></li>
                        @endif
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
