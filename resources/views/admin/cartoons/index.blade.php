@extends('admin.layouts.app')

@section('title', "Today's Cartoon")

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.2em] text-red">Editorial</p>
            <h1 class="mt-2 font-editorial text-4xl font-bold">Today's Cartoon</h1>
            <p class="mt-1 text-sm text-muted">Uploading a new cartoon or reposting an old one automatically replaces the active cartoon shown to readers.</p>
        </div>
    </div>

    @if (session('status'))
        <div class="mt-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            {{ session('status') }}
        </div>
    @endif

    <form class="mt-8 grid gap-4 rounded-3xl border border-line bg-white/80 p-6 md:grid-cols-2" method="POST" enctype="multipart/form-data" action="{{ route('admin.cartoons.store') }}">
        @csrf
        <label class="grid gap-2 text-sm font-semibold" for="title">
            Cartoon Title (optional)
            <input class="rounded-xl border border-ink/20 bg-white px-4 py-3 font-normal" id="title" name="title" type="text" maxlength="180" value="{{ old('title') }}">
        </label>
        <label class="grid gap-2 text-sm font-semibold" for="image">
            Cartoon Image
            <input class="rounded-xl border border-ink/20 bg-white px-4 py-3 font-normal" id="image" name="image" type="file" accept="image/*" required>
            @error('image')
                <span class="text-xs font-normal text-red">{{ $message }}</span>
            @enderror
        </label>
        <label class="grid gap-2 text-sm font-semibold md:col-span-2" for="short_story">
            Short Story / Caption (optional)
            <textarea class="min-h-24 rounded-xl border border-ink/20 bg-white px-4 py-3 font-normal" id="short_story" name="short_story" maxlength="2000">{{ old('short_story') }}</textarea>
        </label>
        <div class="md:col-span-2">
            <button class="rounded-full bg-ink px-6 py-3 text-sm font-semibold text-paper hover:bg-red" type="submit">Upload &amp; Publish Cartoon</button>
        </div>
    </form>

    <div class="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
        @forelse ($cartoons as $cartoon)
            <article class="grid content-between gap-4 rounded-2xl border {{ $cartoon->is_active ? 'border-red bg-red/5' : 'border-line bg-white' }} p-4">
                <div>
                    <div class="mb-2 flex items-center justify-between text-xs font-bold uppercase tracking-wider">
                        <span class="{{ $cartoon->is_active ? 'text-red' : 'text-muted' }}">{{ $cartoon->is_active ? 'Active on Frontend' : 'Archived' }}</span>
                        <span class="text-muted">{{ $cartoon->posted_at?->format('M d, Y') }}</span>
                    </div>
                    <img class="aspect-square w-full rounded-xl object-contain bg-white" src="{{ $cartoon->image_url }}" alt="{{ $cartoon->title ?: 'Cartoon' }}">
                    @if ($cartoon->title)
                        <h2 class="mt-3 font-editorial text-lg font-bold">{{ $cartoon->title }}</h2>
                    @endif
                    @if ($cartoon->short_story)
                        <p class="mt-1 text-sm text-muted">{{ $cartoon->short_story }}</p>
                    @endif
                </div>
                <div class="flex items-center gap-3">
                    @if (! $cartoon->is_active)
                        <form method="POST" action="{{ route('admin.cartoons.repost', $cartoon) }}">
                            @csrf
                            <button class="rounded-full bg-ink px-4 py-2 text-xs font-semibold text-white hover:bg-red" type="submit">Repost</button>
                        </form>
                    @endif
                    <form method="POST" action="{{ route('admin.cartoons.destroy', $cartoon) }}" onsubmit="return confirm('Delete this cartoon?')">
                        @csrf
                        @method('DELETE')
                        <button class="rounded-full border border-ink/20 px-4 py-2 text-xs font-semibold hover:border-red hover:text-red" type="submit">Delete</button>
                    </form>
                </div>
            </article>
        @empty
            <p class="text-sm text-muted">No cartoons uploaded yet.</p>
        @endforelse
    </div>

    <div class="mt-6">{{ $cartoons->links() }}</div>
@endsection
