<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Category;
use App\Support\ArticleAnalytics;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class NewsController extends Controller
{
    public function index(): View
    {
        $latestNews = Article::published()
            ->with(['featuredMedia', 'primaryCategory', 'author'])
            ->withAvg('ratings', 'rating')
            ->withCount('ratings')
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit(9)
            ->get();
        $newsCategories = Category::query()
            ->inMenu()
            ->root()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return view('welcome', compact('latestNews', 'newsCategories'));
    }

    public function show(Article $article, Request $request, ArticleAnalytics $analytics): View
    {
        abort_unless($article->isPublished(), 404);

        $analyticsView = $analytics->recordView($article, $request);
        $article->load(['featuredMedia', 'primaryCategory', 'author']);
        $article->loadAvg('ratings', 'rating');
        $article->loadCount('ratings');

        $visitorToken = session('article_rating_visitor_id');
        $currentRating = is_string($visitorToken)
            ? $article->ratings()->where('visitor_key', hash('sha256', $visitorToken))->value('rating')
            : null;
        $comments = $article->approvedComments()
            ->whereNull('parent_id')
            ->with('user')
            ->latest()
            ->paginate(20);
        $articleBodyParagraphs = preg_split('/\R/u', trim((string) $article->body), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $youtubeVideoInsertionAfter = max(1, (int) floor(count($articleBodyParagraphs) / 2));

        return view('news.show', compact(
            'article',
            'articleBodyParagraphs',
            'analyticsView',
            'comments',
            'currentRating',
            'youtubeVideoInsertionAfter',
        ));
    }

    public function category(Category $category): View
    {
        abort_unless($category->is_active, 404);

        $categoryIds = $category->activeChildren()
            ->pluck('id')
            ->push($category->getKey())
            ->all();
        $articles = Article::published()
            ->with(['featuredMedia', 'primaryCategory', 'author'])
            ->whereHas('categories', fn (Builder $query): Builder => $query->whereIn('categories.id', $categoryIds))
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();
        $subcategories = $category->activeChildren()
            ->orderBy('name')
            ->get();
        $newsCategories = Category::query()
            ->inMenu()
            ->root()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return view('news.category', compact('articles', 'category', 'newsCategories', 'subcategories'));
    }
}
