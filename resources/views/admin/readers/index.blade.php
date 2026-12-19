@extends('admin.layouts.app')

@section('title', 'Registered readers')

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-5">
        <div>
            <p class="text-xs font-bold tracking-[.15em] text-red uppercase">Reader accounts</p>
            <h1 class="mt-2 font-editorial text-4xl font-semibold tracking-tight">Registered readers</h1>
            <p class="mt-2 text-sm text-muted">{{ number_format($totalReaders) }} registered reader accounts in the directory.</p>
        </div>
        <form class="flex w-full max-w-md gap-2" method="GET" action="{{ route('admin.readers.index') }}">
            <label class="sr-only" for="reader-search">Search readers</label>
            <input class="min-w-0 flex-1 rounded-lg border border-line bg-white px-3 py-2 text-sm" id="reader-search" name="search" type="search" maxlength="120" placeholder="Search name or email" value="{{ $search }}">
            <button class="rounded-lg bg-ink px-4 py-2 text-sm font-semibold text-white hover:bg-red" type="submit">Search</button>
        </form>
    </div>

    <section class="mt-8 overflow-hidden rounded-2xl border border-line bg-white" aria-label="Reader list">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-paper text-xs text-muted uppercase">
                    <tr>
                        <th class="px-5 py-4 font-semibold">Reader</th>
                        <th class="px-5 py-4 font-semibold">Email status</th>
                        <th class="px-5 py-4 font-semibold">Account</th>
                        <th class="px-5 py-4 font-semibold">Last login</th>
                        <th class="px-5 py-4 font-semibold">Registered</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($readers as $reader)
                        <tr>
                            <td class="px-5 py-4">
                                <p class="font-semibold">{{ $reader->name }}</p>
                                <p class="mt-1 text-xs text-muted">{{ $reader->email }}</p>
                            </td>
                            <td class="px-5 py-4">
                                @if ($reader->email_verified_at)
                                    <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-800">Verified</span>
                                @else
                                    <span class="rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-800">Unverified</span>
                                @endif
                            </td>
                            <td class="px-5 py-4">
                                <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $reader->is_active ? 'bg-emerald-50 text-emerald-800' : 'bg-red/10 text-red' }}">
                                    {{ $reader->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td class="px-5 py-4 text-muted">{{ $reader->last_login_at?->format('M j, Y H:i') ?? 'Never' }}</td>
                            <td class="px-5 py-4 text-muted">{{ $reader->created_at?->format('M j, Y') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td class="px-5 py-10 text-center text-muted" colspan="5">
                                {{ $search !== '' ? 'No readers match that search.' : 'No reader accounts have registered yet.' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($readers->hasPages())
            <div class="border-t border-line px-5 py-4">{{ $readers->links() }}</div>
        @endif
    </section>
@endsection
