@extends('admin.layouts.app')

@section('title', 'Media library')

@section('content')
    <div>
        <p class="text-xs font-semibold uppercase tracking-[0.2em] text-red">Editorial desk</p>
        <h1 class="mt-2 font-editorial text-4xl font-bold">Media library</h1>
        <p class="mt-2 max-w-2xl text-sm leading-6 text-muted">Upload a JPG, PNG, WebP, GIF, HEIC, AVIF, TIFF, BMP, or SVG image. Originals stay private; optimized WebP versions are published for use in news.</p>
    </div>

    <form class="mt-8 grid gap-5 rounded-2xl border border-ink/10 bg-white p-6 md:grid-cols-2" method="POST" action="{{ route('admin.media.store') }}" enctype="multipart/form-data">
        @csrf
        <label class="grid gap-2 text-sm font-semibold md:col-span-2" for="image">
            Image file (maximum 10 MB)
            <input class="rounded-xl border border-ink/20 bg-white px-4 py-3 font-normal file:mr-4 file:rounded-full file:border-0 file:bg-ink file:px-4 file:py-2 file:text-sm file:font-semibold file:text-white" id="image" name="image" type="file" accept=".jpg,.jpeg,.png,.gif,.webp,.heic,.heif,.avif,.tif,.tiff,.bmp,.svg" required>
        </label>
        <label class="grid gap-2 text-sm font-semibold" for="alt_text">
            Alt text
            <input class="rounded-xl border border-ink/20 bg-white px-4 py-3 font-normal" id="alt_text" name="alt_text" maxlength="255" required value="{{ old('alt_text') }}">
        </label>
        <label class="grid gap-2 text-sm font-semibold" for="credit">
            Image credit
            <input class="rounded-xl border border-ink/20 bg-white px-4 py-3 font-normal" id="credit" name="credit" maxlength="255" value="{{ old('credit') }}">
        </label>
        <label class="grid gap-2 text-sm font-semibold md:col-span-2" for="credit_url">
            Credit link (HTTPS)
            <input class="rounded-xl border border-ink/20 bg-white px-4 py-3 font-normal" id="credit_url" name="credit_url" type="url" maxlength="2048" value="{{ old('credit_url') }}">
        </label>
        <div class="md:col-span-2">
            <button class="rounded-full bg-ink px-5 py-3 text-sm font-semibold text-paper hover:bg-red" type="submit">Upload and convert</button>
        </div>
    </form>

    <section class="mt-12">
        <h2 class="font-editorial text-2xl font-bold">Recent uploads</h2>
        <div class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @forelse ($media as $item)
                <article class="overflow-hidden rounded-2xl border border-ink/10 bg-white">
                    <img class="aspect-[16/10] w-full bg-ink/5 object-cover" src="{{ $item->thumbnail_url }}" alt="{{ $item->alt_text }}" loading="lazy">
                    <div class="grid gap-1 p-4">
                        <h3 class="truncate text-sm font-semibold">{{ $item->alt_text }}</h3>
                        <p class="truncate text-xs text-muted">{{ $item->original_filename }} · {{ Number::fileSize($item->file_size) }}</p>
                        @if ($item->credit)
                            <p class="text-xs text-muted">Credit: {{ $item->credit }}</p>
                        @endif
                    </div>
                </article>
            @empty
                <p class="rounded-2xl border border-dashed border-ink/20 p-8 text-sm text-muted sm:col-span-2 lg:col-span-3">No media uploaded yet.</p>
            @endforelse
        </div>
        <div class="mt-6">{{ $media->links() }}</div>
    </section>
@endsection
