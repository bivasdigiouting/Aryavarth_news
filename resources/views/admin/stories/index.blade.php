@extends('admin.layouts.app')

@section('title', 'Stories')

@section('content')
    <div>
        <p class="text-xs font-semibold uppercase tracking-[0.2em] text-red">Editorial</p>
        <h1 class="mt-2 font-editorial text-4xl font-bold">Stories (Text, PDF &amp; PPT)</h1>
        <p class="mt-1 text-sm text-muted">Post full text stories or upload PDF / PowerPoint (PPT/PPTX) files for readers.</p>
    </div>

    @if (session('status'))
        <div class="mt-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            {{ session('status') }}
        </div>
    @endif

    <form class="mt-8 grid gap-4 rounded-3xl border border-line bg-white/80 p-6 md:grid-cols-2" method="POST" enctype="multipart/form-data" action="{{ route('admin.stories.store') }}">
        @csrf
        <label class="grid gap-2 text-sm font-semibold" for="title">
            Story Title
            <input class="rounded-xl border border-ink/20 bg-white px-4 py-3 font-normal" id="title" name="title" type="text" maxlength="180" required value="{{ old('title') }}">
        </label>
        <label class="grid gap-2 text-sm font-semibold" for="file">
            Upload PDF or PPT/PPTX (optional, max 20MB)
            <input class="rounded-xl border border-ink/20 bg-white px-4 py-3 font-normal" id="file" name="file" type="file" accept=".pdf,.ppt,.pptx">
            @error('file')
                <span class="text-xs font-normal text-red">{{ $message }}</span>
            @enderror
        </label>
        <label class="grid gap-2 text-sm font-semibold md:col-span-2" for="summary">
            Short Summary (optional)
            <textarea class="min-h-20 rounded-xl border border-ink/20 bg-white px-4 py-3 font-normal" id="summary" name="summary" maxlength="1000">{{ old('summary') }}</textarea>
        </label>
        <label class="grid gap-2 text-sm font-semibold md:col-span-2" for="body">
            Full Story Text (optional if uploading PDF/PPT)
            <textarea class="min-h-40 rounded-xl border border-ink/20 bg-white px-4 py-3 font-normal" id="body" name="body" maxlength="50000">{{ old('body') }}</textarea>
            @error('body')
                <span class="text-xs font-normal text-red">{{ $message }}</span>
            @enderror
        </label>
        <div class="md:col-span-2">
            <button class="rounded-full bg-ink px-6 py-3 text-sm font-semibold text-paper hover:bg-red" type="submit">Publish Story</button>
        </div>
    </form>

    <div class="mt-10 grid gap-4">
        @forelse ($stories as $story)
            <article class="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-line bg-white p-5">
                <div>
                    <span class="rounded bg-ink/5 px-2 py-0.5 text-[11px] font-bold uppercase tracking-wider text-red">{{ strtoupper($story->file_type) }}</span>
                    <h2 class="mt-1 font-editorial text-xl font-bold">
                        <a class="hover:text-red" href="{{ route('stories.show', $story) }}" target="_blank">{{ $story->title }}</a>
                    </h2>
                    @if ($story->summary)
                        <p class="mt-1 text-sm text-muted">{{ $story->summary }}</p>
                    @endif
                </div>
                <form method="POST" action="{{ route('admin.stories.destroy', $story) }}" onsubmit="return confirm('Delete this story?')">
                    @csrf
                    @method('DELETE')
                    <button class="rounded-full border border-ink/20 px-4 py-2 text-xs font-semibold hover:border-red hover:text-red" type="submit">Delete</button>
                </form>
            </article>
        @empty
            <p class="text-sm text-muted">No stories published yet.</p>
        @endforelse
    </div>

    <div class="mt-6">{{ $stories->links() }}</div>
@endsection
