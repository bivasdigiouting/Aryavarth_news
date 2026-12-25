<?php

namespace App\Http\Controllers;

use App\Models\Story;
use App\Support\SiteSettings;
use Illuminate\Contracts\View\View;

class StoryPublicController extends Controller
{
    public function index(): View
    {
        $stories = Story::query()
            ->where('is_published', true)
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->paginate(18);

        return view('stories.index', [
            'stories' => $stories,
            'siteSettings' => SiteSettings::forPublicSite(),
        ]);
    }

    public function show(Story $story): View
    {
        abort_unless($story->is_published, 404);

        return view('stories.show', [
            'story' => $story,
            'siteSettings' => SiteSettings::forPublicSite(),
        ]);
    }
}
