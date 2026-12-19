<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title') · Aryavarth Admin</title>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
</head>
<body class="min-h-screen bg-[#1a1b19] font-sans text-white antialiased">
    <header class="border-b border-white/10">
        <div class="mx-auto flex min-h-20 w-[calc(100%-2rem)] max-w-5xl items-center justify-between">
            <a class="font-editorial text-2xl font-bold tracking-tight" href="{{ route('admin.login') }}">Aryavarth</a>
            <span class="border border-white/20 px-2.5 py-1 text-[10px] font-bold tracking-[.15em] text-white/60 uppercase">Admin</span>
        </div>
    </header>
    <main class="mx-auto w-[calc(100%-2rem)] max-w-md py-12 md:py-16">
        @yield('content')
    </main>
</body>
</html>
