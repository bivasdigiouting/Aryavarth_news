@extends('admin.layouts.auth')

@section('title', 'Administrator sign in')

@section('content')
    <div class="mb-8">
        <p class="text-xs font-bold tracking-[.15em] text-red uppercase">Staff access</p>
        <h1 class="mt-2 font-editorial text-4xl font-medium tracking-tight">Administrator sign in</h1>
        <p class="mt-3 text-sm leading-relaxed text-white/60">This area is for authorized Aryavarth staff.</p>
    </div>

    @if (session('status'))
        <p class="mb-5 border border-green-300/20 bg-green-300/10 p-3 text-sm text-green-100">{{ session('status') }}</p>
    @endif
    @if (session('error'))
        <p class="mb-5 border border-red-300/20 bg-red-300/10 p-3 text-sm text-red-100">{{ session('error') }}</p>
    @endif

    <form class="grid gap-5" method="POST" action="{{ route('admin.login.store') }}">
        @csrf
        <label class="grid gap-2 text-sm font-semibold" for="email">
            Email address
            <input class="w-full border border-white/15 bg-white/5 px-3 py-3 font-normal text-white outline-none transition focus:border-red" id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required autofocus>
            @error('email') <span class="text-xs font-normal text-red-300">{{ $message }}</span> @enderror
        </label>
        <label class="grid gap-2 text-sm font-semibold" for="password">
            Password
            <input class="w-full border border-white/15 bg-white/5 px-3 py-3 font-normal text-white outline-none transition focus:border-red" id="password" name="password" type="password" autocomplete="current-password" required>
            @error('password') <span class="text-xs font-normal text-red-300">{{ $message }}</span> @enderror
        </label>
        <div class="flex items-center justify-between gap-4 text-sm">
            <label class="inline-flex items-center gap-2 text-white/60">
                <input class="accent-red" type="checkbox" name="remember" value="1" @checked(old('remember'))>
                Remember me
            </label>
            <a class="text-red-300 hover:underline" href="{{ route('admin.password.request') }}">Forgot password?</a>
        </div>
        <button class="bg-red px-4 py-3 text-sm font-bold text-white transition hover:bg-red/80" type="submit">Sign in</button>
    </form>
@endsection
