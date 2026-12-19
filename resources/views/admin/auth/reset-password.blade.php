@extends('admin.layouts.auth')

@section('title', 'Choose a new admin password')

@section('content')
    <div class="mb-8">
        <p class="text-xs font-bold tracking-[.15em] text-red uppercase">Account recovery</p>
        <h1 class="mt-2 font-editorial text-4xl font-medium tracking-tight">Choose a new password</h1>
    </div>

    <form class="grid gap-5" method="POST" action="{{ route('admin.password.update') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <label class="grid gap-2 text-sm font-semibold" for="email">
            Email address
            <input class="w-full border border-white/15 bg-white/5 px-3 py-3 font-normal text-white outline-none focus:border-red" id="email" name="email" type="email" value="{{ old('email', $email) }}" autocomplete="email" required>
            @error('email') <span class="text-xs font-normal text-red-300">{{ $message }}</span> @enderror
        </label>
        <label class="grid gap-2 text-sm font-semibold" for="password">
            New password
            <input class="w-full border border-white/15 bg-white/5 px-3 py-3 font-normal text-white outline-none focus:border-red" id="password" name="password" type="password" autocomplete="new-password" required>
            @error('password') <span class="text-xs font-normal text-red-300">{{ $message }}</span> @enderror
        </label>
        <label class="grid gap-2 text-sm font-semibold" for="password_confirmation">
            Confirm new password
            <input class="w-full border border-white/15 bg-white/5 px-3 py-3 font-normal text-white outline-none focus:border-red" id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
        </label>
        <button class="bg-red px-4 py-3 text-sm font-bold text-white transition hover:bg-red/80" type="submit">Reset password</button>
    </form>
@endsection
