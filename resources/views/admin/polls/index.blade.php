@extends('admin.layouts.app')

@section('title', 'Reader Polls')

@section('content')
    <div>
        <p class="text-xs font-semibold uppercase tracking-[0.2em] text-red">Engagement</p>
        <h1 class="mt-2 font-editorial text-4xl font-bold">Reader Polls</h1>
        <p class="mt-1 text-sm text-muted">Create a poll with 2 or 3 options to gather reader opinions on the frontend.</p>
    </div>

    @if (session('status'))
        <div class="mt-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            {{ session('status') }}
        </div>
    @endif

    <form class="mt-8 grid gap-4 rounded-3xl border border-line bg-white/80 p-6 md:grid-cols-3" method="POST" action="{{ route('admin.polls.store') }}">
        @csrf
        <label class="grid gap-2 text-sm font-semibold md:col-span-3" for="question">
            Poll Question
            <input class="rounded-xl border border-ink/20 bg-white px-4 py-3 font-normal" id="question" name="question" type="text" maxlength="255" required value="{{ old('question') }}" placeholder="e.g. Should city metro fares be revised?">
        </label>
        <label class="grid gap-2 text-sm font-semibold">
            Option 1
            <input class="rounded-xl border border-ink/20 bg-white px-4 py-3 font-normal" name="options[]" type="text" maxlength="150" required value="{{ old('options.0') }}" placeholder="Yes">
        </label>
        <label class="grid gap-2 text-sm font-semibold">
            Option 2
            <input class="rounded-xl border border-ink/20 bg-white px-4 py-3 font-normal" name="options[]" type="text" maxlength="150" required value="{{ old('options.1') }}" placeholder="No">
        </label>
        <label class="grid gap-2 text-sm font-semibold">
            Option 3 (optional)
            <input class="rounded-xl border border-ink/20 bg-white px-4 py-3 font-normal" name="options[]" type="text" maxlength="150" value="{{ old('options.2') }}" placeholder="Can't say">
        </label>
        @error('options')
            <p class="text-xs text-red md:col-span-3">{{ $message }}</p>
        @enderror
        <div class="md:col-span-3">
            <button class="rounded-full bg-ink px-6 py-3 text-sm font-semibold text-paper hover:bg-red" type="submit">Create &amp; Activate Poll</button>
        </div>
    </form>

    <div class="mt-10 grid gap-5">
        @forelse ($polls as $poll)
            @php $totalVotes = max(1, $poll->options->sum('votes')); @endphp
            <article class="rounded-2xl border {{ $poll->is_active ? 'border-red bg-red/5' : 'border-line bg-white' }} p-5">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="font-editorial text-xl font-bold">{{ $poll->question }}</h2>
                    <div class="flex items-center gap-2">
                        <form method="POST" action="{{ route('admin.polls.toggle', $poll) }}">
                            @csrf
                            <button class="rounded-full {{ $poll->is_active ? 'bg-red text-white' : 'bg-ink text-white' }} px-4 py-1.5 text-xs font-semibold" type="submit">
                                {{ $poll->is_active ? 'Active (Click to Pause)' : 'Activate' }}
                            </button>
                        </form>
                        <form method="POST" action="{{ route('admin.polls.destroy', $poll) }}" onsubmit="return confirm('Delete this poll?')">
                            @csrf
                            @method('DELETE')
                            <button class="rounded-full border border-ink/20 px-4 py-1.5 text-xs font-semibold hover:border-red hover:text-red" type="submit">Delete</button>
                        </form>
                    </div>
                </div>
                <div class="mt-4 grid gap-2">
                    @foreach ($poll->options as $opt)
                        @php $pct = round(($opt->votes / $totalVotes) * 100); @endphp
                        <div class="text-sm">
                            <div class="flex justify-between font-medium">
                                <span>{{ $opt->label }}</span>
                                <span>{{ $opt->votes }} votes ({{ $pct }}%)</span>
                            </div>
                            <div class="mt-1 h-2 w-full overflow-hidden rounded-full bg-ink/10">
                                <div class="h-full bg-ink" style="width: {{ $pct }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </article>
        @empty
            <p class="text-sm text-muted">No polls created yet.</p>
        @endforelse
    </div>

    <div class="mt-6">{{ $polls->links() }}</div>
@endsection
