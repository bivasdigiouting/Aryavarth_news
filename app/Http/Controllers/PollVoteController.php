<?php

namespace App\Http\Controllers;

use App\Models\Poll;
use App\Models\PollOption;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PollVoteController extends Controller
{
    public function store(Request $request, Poll $poll): RedirectResponse
    {
        abort_unless($poll->is_active, 404);

        $validated = $request->validate([
            'option_id' => ['required', 'integer'],
        ]);

        $sessionKey = "voted_poll_{$poll->id}";
        if (! $request->session()->has($sessionKey)) {
            $option = PollOption::query()
                ->where('poll_id', $poll->id)
                ->where('id', $validated['option_id'])
                ->firstOrFail();

            $option->increment('votes');
            $request->session()->put($sessionKey, $option->id);
        }

        return back();
    }
}
