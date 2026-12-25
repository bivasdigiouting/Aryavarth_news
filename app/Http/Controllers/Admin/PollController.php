<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Poll;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PollController extends Controller
{
    public function index(): View
    {
        $admin = Auth::guard('admin')->user();
        abort_unless($admin instanceof Admin, 403);

        $polls = Poll::query()
            ->with('options')
            ->orderByDesc('is_active')
            ->orderByDesc('id')
            ->paginate(20);

        return view('admin.polls.index', compact('polls'));
    }

    public function store(Request $request): RedirectResponse
    {
        $admin = Auth::guard('admin')->user();
        abort_unless($admin instanceof Admin, 403);

        $validated = $request->validate([
            'question' => ['required', 'string', 'max:255'],
            'options' => ['required', 'array', 'min:2', 'max:3'],
            'options.*' => ['nullable', 'string', 'max:150'],
        ]);

        $labels = array_values(array_filter(array_map('trim', $validated['options']), fn ($v) => $v !== ''));
        if (count($labels) < 2) {
            return back()->withErrors(['options' => 'Please provide at least 2 poll options.'])->withInput();
        }

        DB::transaction(function () use ($validated, $labels): void {
            Poll::query()->update(['is_active' => false]);
            $poll = Poll::create([
                'question' => $validated['question'],
                'is_active' => true,
            ]);

            foreach ($labels as $label) {
                $poll->options()->create(['label' => $label, 'votes' => 0]);
            }
        });

        return redirect()->route('admin.polls.index')->with('status', 'Poll created and set active.');
    }

    public function toggle(Poll $poll): RedirectResponse
    {
        $admin = Auth::guard('admin')->user();
        abort_unless($admin instanceof Admin, 403);

        DB::transaction(function () use ($poll): void {
            if (! $poll->is_active) {
                Poll::query()->update(['is_active' => false]);
            }
            $poll->update(['is_active' => ! $poll->is_active]);
        });

        return redirect()->route('admin.polls.index')->with('status', 'Poll status updated.');
    }

    public function destroy(Poll $poll): RedirectResponse
    {
        $admin = Auth::guard('admin')->user();
        abort_unless($admin instanceof Admin, 403);

        $poll->delete();

        return redirect()->route('admin.polls.index')->with('status', 'Poll deleted.');
    }
}
