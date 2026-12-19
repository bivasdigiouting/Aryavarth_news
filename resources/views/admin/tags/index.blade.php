@extends('admin.layouts.app')

@section('title', 'Tags')

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.2em] text-red">Editorial taxonomy</p>
            <h1 class="mt-2 font-editorial text-4xl font-bold">Tags</h1>
        </div>
        <a class="rounded-full bg-ink px-5 py-3 text-sm font-semibold text-paper hover:bg-red" href="{{ route('admin.tags.create') }}">Add tag</a>
    </div>

    <div class="mt-8 overflow-hidden rounded-2xl border border-ink/10 bg-white">
        <table class="w-full text-left text-sm">
            <thead class="bg-ink/[0.03] text-xs uppercase tracking-wide text-muted">
                <tr>
                    <th class="px-5 py-4 font-semibold">Tag</th>
                    <th class="px-5 py-4 font-semibold">Usage</th>
                    <th class="px-5 py-4 font-semibold">Approval</th>
                    <th class="px-5 py-4"><span class="sr-only">Actions</span></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-ink/10">
                @forelse ($tags as $tag)
                    <tr>
                        <td class="px-5 py-4">
                            <p class="font-semibold">{{ $tag->name }}</p>
                            <p class="mt-1 text-xs text-muted">{{ $tag->slug }}</p>
                        </td>
                        <td class="px-5 py-4 text-muted">{{ $tag->usage_count }}</td>
                        <td class="px-5 py-4 text-muted">{{ $tag->is_approved ? 'Approved' : 'Hidden' }}</td>
                        <td class="px-5 py-4 text-right"><a class="font-semibold hover:text-red" href="{{ route('admin.tags.edit', $tag) }}">Edit</a></td>
                    </tr>
                @empty
                    <tr><td class="px-5 py-12 text-center text-muted" colspan="4">No tags yet.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="border-t border-ink/10 px-5 py-4">{{ $tags->links() }}</div>
    </div>
@endsection
