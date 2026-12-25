@extends('layouts.public')

@section('title', $story->title.' | '.$siteSettings['seo_title'])

@section('content')
    <div class="mx-auto max-w-[1000px] px-4 py-8 md:py-12">
        <div class="border-b-2 border-[#111] pb-4">
            <a href="{{ route('stories.index') }}" class="text-xs font-bold uppercase tracking-[0.18em] text-[#b91c1c] hover:underline">&larr; All Stories</a>
            <h1 class="mt-2 font-editorial text-3xl font-black leading-tight text-[#111] sm:text-4xl">{{ $story->title }}</h1>
            @if ($story->summary)
                <p class="mt-3 text-base leading-relaxed text-[#444]">{{ $story->summary }}</p>
            @endif
            <p class="mt-2 text-xs text-[#666]">Published {{ $story->published_at?->format('F j, Y') }}</p>
        </div>

        @if ($story->file_type === 'pdf' && $story->file_url)
            <div class="mt-6">
                <iframe class="h-[80vh] min-h-[540px] w-full rounded-xl border border-[#e5e5e5] bg-white" src="{{ $story->file_url }}" title="{{ $story->title }}"></iframe>
            </div>
        @elseif ($story->file_type === 'ppt' && $story->file_url)
            <div class="mt-6 grid gap-4">
                <iframe class="h-[75vh] min-h-[500px] w-full rounded-xl border border-[#e5e5e5] bg-white" src="https://view.officeapps.live.com/op/embed.aspx?src={{ urlencode($story->file_url) }}" title="{{ $story->title }}"></iframe>
                <p class="text-xs text-[#666]">
                    If the presentation preview does not load on localhost,
                    <a href="{{ $story->file_url }}" target="_blank" rel="noopener noreferrer" class="font-bold text-[#b91c1c] hover:underline">open the PPT file directly</a>.
                </p>
            </div>
        @endif

        @if ($story->body)
            <div class="prose prose-lg mt-8 max-w-none leading-relaxed text-[#222]">
                {!! nl2br(e($story->body)) !!}
            </div>
        @endif
    </div>
@endsection
