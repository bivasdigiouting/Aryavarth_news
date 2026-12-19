<?php

namespace App\Http\Controllers;

use App\Models\Article;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ArticleRatingController extends Controller
{
    public function store(Request $request, Article $article): RedirectResponse
    {
        abort_unless($article->isPublished(), 404);

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
        ]);

        $visitorToken = $request->session()->get('article_rating_visitor_id');

        if (! is_string($visitorToken) || $visitorToken === '') {
            $visitorToken = Str::random(64);
            $request->session()->put('article_rating_visitor_id', $visitorToken);
        }

        $article->ratings()->updateOrCreate(
            ['visitor_key' => hash('sha256', $visitorToken)],
            ['rating' => $validated['rating']],
        );

        return back()->with('rating_success', 'Thanks for rating this story.');
    }
}
