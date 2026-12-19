@extends('layouts.auth')

@section('title', 'Reader sign in')

@section('content')
    <div class="mb-8">
        <p class="text-xs font-bold tracking-[.15em] text-red uppercase">Welcome back</p>
        <h1 class="mt-2 font-editorial text-4xl font-medium tracking-tight">Sign in to your account</h1>
        <p class="mt-3 text-sm leading-relaxed text-muted">Sign in to join the conversation and save stories for later.</p>
    </div>

    @if (session('status'))
        <p class="mb-5 border border-green-800/20 bg-green-800/5 p-3 text-sm text-green-900">{{ session('status') }}</p>
    @endif
    @if (session('error'))
        <p class="mb-5 border border-red/20 bg-red/5 p-3 text-sm text-red">{{ session('error') }}</p>
    @endif

    <form class="grid gap-5" method="POST" action="{{ route('login.store') }}">
        @csrf
        <label class="grid gap-2 text-sm font-semibold" for="email">
            Email address
            <input class="w-full border border-line bg-white px-3 py-3 font-normal outline-none transition focus:border-red" id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required autofocus>
            @error('email') <span class="text-xs font-normal text-red">{{ $message }}</span> @enderror
        </label>
        <label class="grid gap-2 text-sm font-semibold" for="password">
            Password
            <input class="w-full border border-line bg-white px-3 py-3 font-normal outline-none transition focus:border-red" id="password" name="password" type="password" autocomplete="current-password" required>
            @error('password') <span class="text-xs font-normal text-red">{{ $message }}</span> @enderror
        </label>
        <div class="flex items-center justify-between gap-4 text-sm">
            <label class="inline-flex items-center gap-2 text-muted">
                <input class="accent-red" type="checkbox" name="remember" value="1" @checked(old('remember'))>
                Remember me
            </label>
            <a class="text-red hover:underline" href="{{ route('password.request') }}">Forgot password?</a>
        </div>
        <button class="bg-ink px-4 py-3 text-sm font-bold text-white transition hover:bg-red" type="submit">Sign in</button>
    </form>

    <p class="mt-7 text-center text-sm text-muted">New to Aryavarth? <a class="font-semibold text-red hover:underline" href="{{ route('register') }}">Create an account</a></p>
@endsection
