@extends('layouts.public')

@section('title', $category->name.' | '.$siteSettings['seo_title'])
@section('meta_description', $category->description ?: $siteSettings['seo_description'])

@section('content')
    <div class="mx-auto max-w-[1320px] px-4 py-8">
        <div class="border-b-2 border-[#111] pb-4">
            <p class="text-xs font-bold uppercase tracking-[0.2em] text-[#b91c1c]">Section</p>
            <h1 class="mt-1 font-editorial text-3xl font-black text-[#111] sm:text-4xl">{{ $category->name }}</h1>
            @if ($category->description)
                <p class="mt-2 max-w-2xl text-sm text-[#555]">{{ $category->description }}</p>
            @endif
        </div>

        <div class="mt-8 grid gap-8 lg:grid-cols-12">
            <div class="lg:col-span-8">
                <div class="divide-y divide-[#e5e5e5]">
                    @forelse ($articles as $article)
                        <article class="grid gap-4 py-5 first:pt-0 sm:grid-cols-12">
                            @if ($article->featuredMedia)
                                <a href="{{ route('news.show', $article) }}" class="block overflow-hidden bg-[#f0f0f0] sm:col-span-4">
                                    <img class="aspect-[16/10] w-full object-cover" src="{{ $article->featuredMedia->thumbnail_url }}" alt="{{ $article->featuredMedia->alt_text ?: $article->title }}">
                                </a>
                            @endif
                            <div class="{{ $article->featuredMedia ? 'sm:col-span-8' : 'sm:col-span-12' }}">
                                <h2 class="font-editorial text-xl font-bold leading-snug text-[#111]">
                                    <a href="{{ route('news.show', $article) }}" class="hover:text-[#b91c1c]">{{ $article->title }}</a>
                                </h2>
                                @if ($article->summary)
                                    <p class="mt-2 text-sm leading-relaxed text-[#555]">{{ $article->summary }}</p>
                                @endif
                                <p class="mt-2 text-xs text-[#777]">{{ $article->published_at?->format('M d, Y') }}</p>
                            </div>
                        </article>
                    @empty
                        <p class="py-8 text-sm text-[#666]">No published stories in this section yet.</p>
                    @endforelse
                </div>

                @if (method_exists($articles, 'links'))
                    <div class="mt-8">
                        {{ $articles->links() }}
                    </div>
                @endif
            </div>

            <aside class="lg:col-span-4">
                @if (!empty($siteSettings['adsense_enabled']) && !empty($siteSettings['adsense_slot_sidebar']))
                    <div class="border border-[#e5e5e5] bg-[#f8f8f8] p-3 text-center">
                        <p class="mb-1 text-[10px] font-semibold uppercase tracking-[0.2em] text-[#888]">Advertisement</p>
                        <x-adsense-slot :slot="$siteSettings['adsense_slot_sidebar']" format="auto" class="my-0 text-center" />
                    </div>
                @endif
            </aside>
        </div>
    </div>
@endsection
