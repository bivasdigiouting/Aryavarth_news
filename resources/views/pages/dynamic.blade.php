@extends('layouts.public')

@section('title', $pageTitle.' | '.$siteSettings['seo_title'])

@section('content')
    <div class="mx-auto max-w-[900px] px-4 py-10">
        <div class="border-b-2 border-[#111] pb-4">
            <p class="text-xs font-bold uppercase tracking-[0.2em] text-[#b91c1c]">Information</p>
            <h1 class="mt-1 font-editorial text-3xl font-black text-[#111] sm:text-4xl">{{ $pageTitle }}</h1>
        </div>

        <div class="prose prose-lg mt-6 max-w-none leading-relaxed text-[#222]">
            @if (trim((string) $content) !== '')
                {!! $content !!}
            @else
                <p class="text-[#666]">Content for {{ $pageTitle }} can be updated from <strong>Admin &rarr; Settings &rarr; Dynamic Pages Content</strong>.</p>
            @endif
        </div>
    </div>
@endsection
