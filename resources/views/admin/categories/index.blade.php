@extends('admin.layouts.app')

@section('title', 'Categories')

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.2em] text-red">Editorial taxonomy</p>
            <h1 class="mt-2 font-editorial text-4xl font-bold">Categories</h1>
        </div>
        <a class="rounded-full bg-ink px-5 py-3 text-sm font-semibold text-paper hover:bg-red" href="{{ route('admin.categories.create') }}">Add category</a>
    </div>

    <div class="mt-8 overflow-hidden rounded-2xl border border-ink/10 bg-white">
        <table class="w-full text-left text-sm">
            <thead class="bg-ink/[0.03] text-xs uppercase tracking-wide text-muted">
                <tr>
                    <th class="px-5 py-4 font-semibold">Category</th>
                    <th class="px-5 py-4 font-semibold">Menu</th>
                    <th class="px-5 py-4 font-semibold">Status</th>
                    <th class="px-5 py-4"><span class="sr-only">Actions</span></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-ink/10">
                @forelse ($categories as $category)
                    <tr>
                        <td class="px-5 py-4 font-semibold">{{ $category->full_path }}</td>
                        <td class="px-5 py-4 text-muted">{{ $category->show_in_menu ? 'Visible' : 'Hidden' }}</td>
                        <td class="px-5 py-4 text-muted">{{ $category->is_active ? 'Active' : 'Inactive' }}</td>
                        <td class="px-5 py-4 text-right"><a class="font-semibold hover:text-red" href="{{ route('admin.categories.edit', $category) }}">Edit</a></td>
                    </tr>
                @empty
                    <tr><td class="px-5 py-12 text-center text-muted" colspan="4">No categories yet.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="border-t border-ink/10 px-5 py-4">{{ $categories->links() }}</div>
    </div>
@endsection
