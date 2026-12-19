@extends('admin.layouts.app')

@section('title', 'E-paper')

@section('content')
    <div>
        <p class="text-xs font-semibold uppercase tracking-[0.2em] text-red">Editorial desk</p>
        <h1 class="mt-2 font-editorial text-4xl font-bold">E-paper editions</h1>
        <p class="mt-2 max-w-2xl text-sm leading-6 text-muted">Uploaded PDFs stay private until you publish their edition to the public site.</p>
    </div>

    <form class="mt-8 grid gap-5 rounded-2xl border border-ink/10 bg-white p-6 md:grid-cols-2" method="POST" action="{{ route('admin.epaper.store') }}" enctype="multipart/form-data">
        @csrf
        <label class="grid gap-2 text-sm font-semibold md:col-span-2" for="title">
            Edition headline
            <input class="rounded-xl border border-ink/20 bg-white px-4 py-3 font-normal" id="title" name="title" maxlength="180" required value="{{ old('title') }}">
        </label>
        <label class="grid gap-2 text-sm font-semibold" for="edition_name">
            Edition name
            <input class="rounded-xl border border-ink/20 bg-white px-4 py-3 font-normal" id="edition_name" name="edition_name" maxlength="255" value="{{ old('edition_name') }}">
        </label>
        <label class="grid gap-2 text-sm font-semibold" for="edition_date">
            Edition date
            <input class="rounded-xl border border-ink/20 bg-white px-4 py-3 font-normal" id="edition_date" name="edition_date" type="date" required value="{{ old('edition_date', now()->toDateString()) }}">
        </label>
        <label class="grid gap-2 text-sm font-semibold" for="region">
            Region
            <input class="rounded-xl border border-ink/20 bg-white px-4 py-3 font-normal" id="region" name="region" maxlength="255" value="{{ old('region') }}">
        </label>
        <label class="grid gap-2 text-sm font-semibold md:col-span-2" for="description">
            Description
            <textarea class="min-h-24 rounded-xl border border-ink/20 bg-white px-4 py-3 font-normal" id="description" name="description" maxlength="5000">{{ old('description') }}</textarea>
        </label>
        <label class="grid gap-2 text-sm font-semibold md:col-span-2" for="file">
            E-paper PDF (maximum 100 MB)
            <input class="rounded-xl border border-ink/20 bg-white px-4 py-3 font-normal file:mr-4 file:rounded-full file:border-0 file:bg-ink file:px-4 file:py-2 file:text-sm file:font-semibold file:text-white" id="file" name="file" type="file" accept=".pdf,application/pdf" required>
        </label>
        <div class="md:col-span-2">
            <button class="rounded-full bg-ink px-5 py-3 text-sm font-semibold text-paper hover:bg-red" type="submit">Upload e-paper draft</button>
        </div>
    </form>

    <section class="mt-12">
        <h2 class="font-editorial text-2xl font-bold">Uploaded editions</h2>
        <div class="mt-5 grid gap-4">
            @forelse ($editions as $edition)
                <article class="grid gap-4 rounded-2xl border border-ink/10 bg-white p-5 md:grid-cols-[1fr_auto] md:items-center">
                    <div>
                        <h3 class="font-editorial text-xl font-bold">{{ $edition->title }}</h3>
                        <p class="mt-1 text-xs text-muted">
                            {{ $edition->edition_date->format('F j, Y') }}
                            @if ($edition->region)
                                · {{ $edition->region }}
                            @endif
                        </p>
                        <ul class="mt-3 grid gap-2 text-sm">
                            @foreach ($edition->files as $file)
                                <li>
                                    <a class="font-semibold text-red hover:underline" href="{{ route('admin.epaper.files.download', $file) }}">{{ $file->original_filename }}</a>
                                    <span class="text-xs text-muted">({{ Number::fileSize($file->file_size) }})</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                    <div class="flex flex-wrap items-center gap-3">
                        <span class="rounded-full bg-ink/5 px-3 py-1 text-xs font-semibold">{{ ucfirst($edition->status) }}</span>
                        @if ($edition->status === 'draft')
                            <form method="POST" action="{{ route('admin.epaper.publish', $edition) }}">
                                @csrf
                                <button class="rounded-full bg-red px-4 py-2 text-xs font-semibold text-white hover:bg-red/90" type="submit">Publish to frontend</button>
                            </form>
                        @else
                            <a class="text-xs font-semibold text-red hover:underline" href="{{ route('epaper.show', $edition) }}">View on site</a>
                        @endif
                    </div>
                </article>
            @empty
                <p class="rounded-2xl border border-dashed border-ink/20 p-8 text-sm text-muted">No e-paper editions uploaded yet.</p>
            @endforelse
        </div>
        <div class="mt-6">{{ $editions->links() }}</div>
    </section>
@endsection
