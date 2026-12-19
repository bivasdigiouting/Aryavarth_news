@extends('layouts.auth')

@section('title', 'Verify your email')

@section('content')
    <div class="mb-8">
        <p class="text-xs font-bold tracking-[.15em] text-red uppercase">One last step</p>
        <h1 class="mt-2 font-editorial text-4xl font-medium tracking-tight">Verify your email</h1>
        <p class="mt-3 text-sm leading-relaxed text-muted">We sent a verification link to your inbox. Verify your address to finish setting up your reader account.</p>
    </div>

    @if (session('status'))
        <p class="mb-5 border border-green-800/20 bg-green-800/5 p-3 text-sm text-green-900">{{ session('status') }}</p>
    @endif

    <form method="POST" action="{{ route('verification.send') }}">
        @csrf
        <button class="w-full bg-ink px-4 py-3 text-sm font-bold text-white transition hover:bg-red" type="submit">Send another verification link</button>
    </form>
    <form class="mt-4 text-center" method="POST" action="{{ route('logout') }}">
        @csrf
        <button class="text-sm text-muted hover:text-red" type="submit">Sign out</button>
    </form>
@endsection
