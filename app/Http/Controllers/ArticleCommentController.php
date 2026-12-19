<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ArticleCommentController extends Controller
{
    public function store(Request $request, Article $article): RedirectResponse
    {
        abort_unless($article->isPublished(), 404);

        $validated = $request->validate([
            'content' => ['required', 'string', 'max:2000'],
        ]);

        $reader = $request->user('web');
        abort_unless($reader instanceof User, 403);

        $article->comments()->create([
            'user_id' => $reader->getKey(),
            'content' => $validated['content'],
            'is_approved' => true,
        ]);
        $article->increment('comment_count');

        return back()->with('comment_success', 'Your comment has been published.');
    }
}
