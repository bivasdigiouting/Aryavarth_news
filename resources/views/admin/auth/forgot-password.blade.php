@extends('admin.layouts.auth')

@section('title', 'Reset admin password')

@section('content')
    <div class="mb-8">
        <p class="text-xs font-bold tracking-[.15em] text-red uppercase">Account recovery</p>
        <h1 class="mt-2 font-editorial text-4xl font-medium tracking-tight">Reset your password</h1>
        <p class="mt-3 text-sm leading-relaxed text-white/60">If an administrator account matches your email, a reset link will be sent.</p>
    </div>

    @if (session('status'))
        <p class="mb-5 border border-green-300/20 bg-green-300/10 p-3 text-sm text-green-100">{{ session('status') }}</p>
    @endif

    <form class="grid gap-5" method="POST" action="{{ route('admin.password.email') }}">
        @csrf
        <label class="grid gap-2 text-sm font-semibold" for="email">
            Email address
            <input class="w-full border border-white/15 bg-white/5 px-3 py-3 font-normal text-white outline-none focus:border-red" id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required autofocus>
            @error('email') <span class="text-xs font-normal text-red-300">{{ $message }}</span> @enderror
        </label>
        <button class="bg-red px-4 py-3 text-sm font-bold text-white transition hover:bg-red/80" type="submit">Send reset link</button>
    </form>
    <p class="mt-7 text-center text-sm"><a class="text-red-300 hover:underline" href="{{ route('admin.login') }}">Back to admin sign in</a></p>
@endsection
