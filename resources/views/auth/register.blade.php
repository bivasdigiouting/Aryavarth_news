@extends('layouts.auth')

@section('title', 'Create an account')

@section('content')
    <div class="mb-8">
        <p class="text-xs font-bold tracking-[.15em] text-red uppercase">Join the conversation</p>
        <h1 class="mt-2 font-editorial text-4xl font-medium tracking-tight">Create your account</h1>
        <p class="mt-3 text-sm leading-relaxed text-muted">Create an account to comment and save stories. You can rate news without signing in.</p>
    </div>

    <form class="grid gap-5" method="POST" action="{{ route('register.store') }}">
        @csrf
        <label class="grid gap-2 text-sm font-semibold" for="name">
            Your name
            <input class="w-full border border-line bg-white px-3 py-3 font-normal outline-none transition focus:border-red" id="name" name="name" type="text" value="{{ old('name') }}" autocomplete="name" maxlength="255" required autofocus>
            @error('name') <span class="text-xs font-normal text-red">{{ $message }}</span> @enderror
        </label>
        <label class="grid gap-2 text-sm font-semibold" for="email">
            Email address
            <input class="w-full border border-line bg-white px-3 py-3 font-normal outline-none transition focus:border-red" id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required>
            @error('email') <span class="text-xs font-normal text-red">{{ $message }}</span> @enderror
        </label>
        <label class="grid gap-2 text-sm font-semibold" for="password">
            Password
            <input class="w-full border border-line bg-white px-3 py-3 font-normal outline-none transition focus:border-red" id="password" name="password" type="password" autocomplete="new-password" required>
            @error('password') <span class="text-xs font-normal text-red">{{ $message }}</span> @enderror
        </label>
        <label class="grid gap-2 text-sm font-semibold" for="password_confirmation">
            Confirm password
            <input class="w-full border border-line bg-white px-3 py-3 font-normal outline-none transition focus:border-red" id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
        </label>
        <label class="inline-flex items-start gap-2 text-sm leading-relaxed text-muted">
            <input class="mt-1 accent-red" type="checkbox" name="terms" value="1" @checked(old('terms')) required>
            <span>I agree to the Aryavarth reader terms and privacy policy.</span>
        </label>
        @error('terms') <span class="-mt-4 text-xs text-red">{{ $message }}</span> @enderror
        <button class="bg-ink px-4 py-3 text-sm font-bold text-white transition hover:bg-red" type="submit">Create account</button>
    </form>

    <p class="mt-7 text-center text-sm text-muted">Already registered? <a class="font-semibold text-red hover:underline" href="{{ route('login') }}">Sign in</a></p>
@endsection
