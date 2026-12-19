<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Support\ArticleAnalytics;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ArticleReadTimeController extends Controller
{
    public function store(Request $request, Article $article, ArticleAnalytics $analytics): Response
    {
        abort_unless($article->isPublished(), 404);

        $validated = $request->validate([
            'view_id' => ['required', 'integer', 'min:1'],
            'signature' => ['required', 'regex:/\A[a-f0-9]{64}\z/'],
            'seconds' => ['required', 'integer', 'min:1', 'max:1800'],
        ]);

        abort_unless($analytics->recordReadTime(
            $article,
            $request,
            (int) $validated['view_id'],
            $validated['signature'],
            (int) $validated['seconds'],
        ), 404);

        return response()->noContent();
    }
}
