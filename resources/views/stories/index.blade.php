@extends('layouts.public')

@section('title', 'Stories | '.$siteSettings['seo_title'])

@section('content')
    <div class="mx-auto max-w-[1320px] px-4 py-8 md:py-12">
        <div class="border-b-2 border-[#111] pb-4">
            <p class="text-xs font-bold uppercase tracking-[0.2em] text-[#b91c1c]">Special Features</p>
            <h1 class="mt-1 font-editorial text-3xl font-black text-[#111] sm:text-4xl">Stories</h1>
        </div>

        <div class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            @forelse ($stories as $story)
                <article class="flex flex-col justify-between rounded-xl border border-[#e5e5e5] bg-white p-5 shadow-sm transition hover:shadow-md">
                    <div>
                        <span class="rounded bg-[#fef2f2] px-2.5 py-0.5 text-[11px] font-bold uppercase tracking-wider text-[#b91c1c]">
                            {{ strtoupper($story->file_type) }}
                        </span>
                        <h2 class="mt-2 font-editorial text-xl font-bold leading-snug text-[#111]">
                            <a href="{{ route('stories.show', $story) }}" class="hover:text-[#b91c1c]">{{ $story->title }}</a>
                        </h2>
                        @if ($story->summary)
                            <p class="mt-2 text-sm leading-relaxed text-[#555]">{{ $story->summary }}</p>
                        @endif
                    </div>
                    <div class="mt-4 flex items-center justify-between text-xs text-[#777]">
                        <span>{{ $story->published_at?->format('M d, Y') }}</span>
                        <a href="{{ route('stories.show', $story) }}" class="font-bold text-[#b91c1c] hover:underline">Read &rarr;</a>
                    </div>
                </article>
            @empty
                <p class="rounded-xl border border-dashed border-[#d4d4d4] bg-white p-8 text-sm text-[#666] sm:col-span-2 lg:col-span-3">No stories published yet.</p>
            @endforelse
        </div>

        <div class="mt-8">{{ $stories->links() }}</div>
    </div>
@endsection
