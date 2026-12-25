<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Dashboard') · Aryavarth Admin</title>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
</head>
<body class="min-h-screen overflow-x-hidden bg-paper font-sans text-ink antialiased">
    <header class="border-b border-ink">
        <div class="mx-auto flex min-h-16 w-[calc(100%-2rem)] max-w-6xl items-center justify-between gap-4">
            <a class="font-editorial text-xl font-bold" href="{{ route('admin.dashboard') }}">Aryavarth <span class="font-sans text-xs font-normal text-muted">Admin</span></a>
            <div class="flex items-center gap-5">
                <a class="text-sm text-muted hover:text-ink" href="{{ route('admin.articles.index') }}">News</a>
                @if (auth('admin')->user()->hasPermission('readers.view'))
                    <a class="text-sm text-muted hover:text-ink" href="{{ route('admin.readers.index') }}">Readers</a>
                @endif
                @if (auth('admin')->user()->hasPermission('epaper.manage'))
                    <a class="text-sm text-muted hover:text-ink" href="{{ route('admin.epaper.index') }}">E-paper</a>
                @endif
                <a class="text-sm text-muted hover:text-ink" href="{{ route('admin.cartoons.index') }}">Cartoons</a>
                <a class="text-sm text-muted hover:text-ink" href="{{ route('admin.polls.index') }}">Polls</a>
                <a class="text-sm text-muted hover:text-ink" href="{{ route('admin.stories.index') }}">Stories</a>
                @if (auth('admin')->user()->hasPermission('categories.manage'))
                    <a class="text-sm text-muted hover:text-ink" href="{{ route('admin.categories.index') }}">Categories</a>
                @endif
                @if (auth('admin')->user()->hasPermission('tags.manage'))
                    <a class="text-sm text-muted hover:text-ink" href="{{ route('admin.tags.index') }}">Tags</a>
                @endif
                @if (auth('admin')->user()->hasPermission('media.manage'))
                    <a class="text-sm text-muted hover:text-ink" href="{{ route('admin.media.index') }}">Media</a>
                @endif
                @if (auth('admin')->user()->hasPermission('settings.manage'))
                    <a class="text-sm text-muted hover:text-ink" href="{{ route('admin.settings.edit') }}">Settings</a>
                @endif
                <form method="POST" action="{{ route('admin.logout') }}">
                    @csrf
                    <button class="text-sm text-muted hover:text-red" type="submit">Sign out</button>
                </form>
            </div>
        </div>
    </header>
    <main class="mx-auto w-[calc(100%-2rem)] max-w-6xl py-10 md:py-14">
        @if (session('status'))
            <div class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="mb-6 rounded-xl border border-red/30 bg-red/5 px-4 py-3 text-sm text-red">
                <ul class="list-inside list-disc">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
        @yield('content')
    </main>
</body>
</html>
