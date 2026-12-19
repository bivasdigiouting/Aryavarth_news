<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · Aryavarth News</title>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
</head>
<body class="min-h-screen bg-paper font-sans text-ink antialiased">
    <header class="border-b border-line">
        <div class="mx-auto flex min-h-20 w-[calc(100%-2rem)] max-w-5xl items-center justify-between">
            <a class="font-editorial text-2xl font-bold tracking-tight" href="{{ route('home') }}">Aryavarth News</a>
            <a class="text-sm text-muted hover:text-red" href="{{ route('home') }}">Back to news</a>
        </div>
    </header>
    <main class="mx-auto w-[calc(100%-2rem)] max-w-md py-12 md:py-16">
        @yield('content')
    </main>
</body>
</html>
