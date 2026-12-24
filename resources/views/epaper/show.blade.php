@extends('layouts.public')

@section('title', $edition->title.' | '.$siteSettings['seo_title'])
@section('meta_description', $edition->description ?: $siteSettings['seo_description'])

@section('content')
    <div class="mx-auto max-w-[1320px] px-4 py-8 md:py-12">
        <p class="text-xs font-bold uppercase tracking-[0.16em] text-red">{{ $edition->edition_name ?: $edition->region ?: 'E-paper edition' }}</p>
        <h1 class="mt-3 font-editorial text-3xl font-bold tracking-tight md:text-5xl">{{ $edition->title }}</h1>
        <p class="mt-3 text-sm font-semibold text-red">The Aryavarth Express</p>
        <p class="mt-2 text-sm text-muted">{{ $edition->edition_date->format('F j, Y') }}</p>
        @if ($edition->description)
            <p class="mt-4 max-w-3xl text-sm leading-6 text-muted">{{ $edition->description }}</p>
        @endif
        <div class="mt-6 flex flex-wrap gap-3">
            <a class="rounded-full border border-ink/15 px-4 py-2 text-sm font-semibold hover:border-red hover:text-red" href="{{ route('epaper.index') }}">Back to editions</a>
        </div>
        <iframe class="mt-6 h-[75vh] min-h-[540px] w-full rounded-xl border border-ink/15 bg-white" src="{{ route('epaper.pdf', $edition) }}" title="{{ $edition->title }} e-paper PDF"></iframe>
        <p class="mt-3 text-xs text-muted">If the PDF does not display in your browser, use the download link when available.</p>
    </div>
@endsection
