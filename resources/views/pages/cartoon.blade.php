@extends('layouts.public')

@section('title', "Today's Cartoon | ".$siteSettings['seo_title'])

@section('content')
    <div class="mx-auto max-w-[960px] px-4 py-10">
        <div class="border-b-2 border-[#111] pb-4">
            <p class="text-xs font-bold uppercase tracking-[0.2em] text-[#b91c1c]">Editorial Cartoon</p>
            <h1 class="mt-1 font-editorial text-3xl font-black text-[#111] sm:text-4xl">
                {{ $cartoon?->title ?: "Today's Cartoon" }}
            </h1>
            @if ($cartoon?->posted_at)
                <p class="mt-2 text-xs text-[#666]">Published {{ $cartoon->posted_at->format('F j, Y') }}</p>
            @endif
        </div>

        @if ($cartoon)
            <div class="mt-8 rounded-2xl border border-[#e5e5e5] bg-white p-6 shadow-sm">
                <img class="mx-auto max-h-[75vh] w-full rounded-xl object-contain" src="{{ $cartoon->image_url }}" alt="{{ $cartoon->title ?: "Today's Cartoon" }}">
                @if ($cartoon->short_story)
                    <p class="mt-5 text-base leading-relaxed text-[#333]">{{ $cartoon->short_story }}</p>
                @endif
            </div>
        @else
            <div class="mt-8 rounded-2xl border border-dashed border-[#d4d4d4] bg-white p-10 text-center">
                <p class="text-base text-[#666]">No cartoon is published right now.</p>
            </div>
        @endif
    </div>
@endsection
