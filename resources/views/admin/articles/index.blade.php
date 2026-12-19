@extends('admin.layouts.app')

@section('title', 'News')

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.2em] text-red">Editorial desk</p>
            <h1 class="mt-2 font-editorial text-4xl font-bold">News</h1>
        </div>
        @if (auth('admin')->user()->can('create', \App\Models\Article::class))
            <a class="rounded-full bg-ink px-5 py-3 text-sm font-semibold text-paper hover:bg-red" href="{{ route('admin.articles.create') }}">Write news</a>
        @endif
    </div>

    <form class="mt-8 flex flex-wrap items-center gap-3" method="GET">
        <label class="sr-only" for="status">Filter by status</label>
        <select class="rounded-full border border-ink/20 bg-white px-4 py-2 text-sm" id="status" name="status">
            <option value="">All statuses</option>
            @foreach (['draft', 'review', 'scheduled', 'published', 'archived'] as $status)
                <option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>
            @endforeach
        </select>
        <button class="rounded-full border border-ink/20 px-4 py-2 text-sm font-semibold hover:border-ink" type="submit">Filter</button>
    </form>

    <div class="mt-6 overflow-hidden rounded-2xl border border-ink/10 bg-white">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[700px] text-left text-sm">
                <thead class="bg-ink/[0.03] text-xs uppercase tracking-wide text-muted">
                    <tr>
                        <th class="px-5 py-4 font-semibold">Story</th>
                        <th class="px-5 py-4 font-semibold">Author</th>
                        <th class="px-5 py-4 font-semibold">Status</th>
                        <th class="px-5 py-4 font-semibold">Updated</th>
                        <th class="px-5 py-4"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-ink/10">
                    @forelse ($articles as $article)
                        <tr>
                            <td class="px-5 py-4">
                                <a class="font-semibold text-ink hover:text-red" href="{{ route('admin.articles.edit', $article) }}">{{ $article->title }}</a>
                                <p class="mt-1 text-xs font-semibold text-red">The Aryavarth Express</p>
                                <p class="mt-1 text-xs text-muted">{{ $article->primaryCategory?->name ?? 'Uncategorized' }}</p>
                            </td>
                            <td class="px-5 py-4 text-muted">{{ $article->author?->name ?? 'Unknown' }}</td>
                            <td class="px-5 py-4">
                                <span class="rounded-full bg-ink/5 px-3 py-1 text-xs font-semibold">{{ ucfirst($article->status) }}</span>
                            </td>
                            <td class="px-5 py-4 text-muted">{{ $article->updated_at->diffForHumans() }}</td>
                            <td class="px-5 py-4 text-right">
                                @if (auth('admin')->user()->can('update', $article))
                                    <a class="font-semibold hover:text-red" href="{{ route('admin.articles.edit', $article) }}">Edit</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td class="px-5 py-12 text-center text-muted" colspan="5">No news yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-ink/10 px-5 py-4">{{ $articles->links() }}</div>
    </div>
@endsection
