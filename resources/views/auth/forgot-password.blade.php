@extends('layouts.auth')

@section('title', 'Reset your password')

@section('content')
    <div class="mb-8">
        <p class="text-xs font-bold tracking-[.15em] text-red uppercase">Account recovery</p>
        <h1 class="mt-2 font-editorial text-4xl font-medium tracking-tight">Forgot your password?</h1>
        <p class="mt-3 text-sm leading-relaxed text-muted">Enter your email and, if an account matches, we’ll send a reset link.</p>
    </div>

    @if (session('status'))
        <p class="mb-5 border border-green-800/20 bg-green-800/5 p-3 text-sm text-green-900">{{ session('status') }}</p>
    @endif

    <form class="grid gap-5" method="POST" action="{{ route('password.email') }}">
        @csrf
        <label class="grid gap-2 text-sm font-semibold" for="email">
            Email address
            <input class="w-full border border-line bg-white px-3 py-3 font-normal outline-none focus:border-red" id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required autofocus>
            @error('email') <span class="text-xs font-normal text-red">{{ $message }}</span> @enderror
        </label>
        <button class="bg-ink px-4 py-3 text-sm font-bold text-white transition hover:bg-red" type="submit">Send reset link</button>
    </form>

    <p class="mt-7 text-center text-sm"><a class="font-semibold text-red hover:underline" href="{{ route('login') }}">Back to sign in</a></p>
@endsection
