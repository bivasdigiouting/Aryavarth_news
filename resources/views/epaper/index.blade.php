@extends('layouts.public')

@section('title', 'E-paper | '.$siteSettings['seo_title'])

@section('content')
    <div class="mx-auto max-w-[1320px] px-4 py-8 md:py-12">
        <p class="text-xs font-bold uppercase tracking-[0.16em] text-red">The printed edition, online</p>
        <h1 class="mt-3 font-editorial text-4xl font-bold tracking-tight md:text-5xl">E-paper editions</h1>
        <p class="mt-3 text-sm font-semibold text-red">The Aryavarth Express</p>

        <section class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-3" aria-label="Published e-paper editions">
            @forelse ($editions as $edition)
                <article class="grid content-start gap-4 rounded-2xl border border-ink/10 bg-white p-5">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wide text-red">{{ $edition->edition_name ?: $edition->region ?: 'Daily edition' }}</p>
                        <h2 class="mt-2 font-editorial text-2xl font-bold leading-tight">
                            <a class="hover:text-red" href="{{ route('epaper.show', $edition) }}">{{ $edition->title }}</a>
                        </h2>
                        <p class="mt-2 text-sm font-semibold text-red">The Aryavarth Express</p>
                        <p class="mt-2 text-xs text-muted">{{ $edition->edition_date->format('F j, Y') }}</p>
                        @if ($edition->description)
                            <p class="mt-3 text-sm leading-6 text-muted">{{ $edition->description }}</p>
                        @endif
                    </div>
                    <div class="flex flex-wrap gap-3">
                        <a class="rounded-full bg-ink px-4 py-2 text-xs font-semibold text-white hover:bg-red" href="{{ route('epaper.show', $edition) }}">Read edition</a>
                    </div>
                </article>
            @empty
                <p class="rounded-2xl border border-dashed border-ink/20 bg-white p-8 text-sm text-muted sm:col-span-2 lg:col-span-3">No published e-paper editions are available yet.</p>
            @endforelse
        </section>
        <div class="mt-8">{{ $editions->links() }}</div>
    </div>
@endsection
