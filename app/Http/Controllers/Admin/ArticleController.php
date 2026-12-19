<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreArticleRequest;
use App\Http\Requests\Admin\UpdateArticleRequest;
use App\Models\Admin;
use App\Models\Article;
use App\Models\ArticleRevision;
use App\Models\Category;
use App\Models\Media;
use App\Models\SlugRedirect;
use App\Models\Tag;
use App\Services\AiNewsDraftService;
use App\Services\Media\MediaLibraryUploader;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Throwable;

class ArticleController extends Controller
{
    public function index(): View
    {
        $admin = Auth::guard('admin')->user();
        abort_unless($admin instanceof Admin && $admin->can('viewAny', Article::class), 403);

        $articles = Article::query()
            ->with(['author', 'primaryCategory'])
            ->when(
                in_array(request('status'), ['draft', 'review', 'scheduled', 'published', 'archived'], true),
                fn (Builder $query): Builder => $query->where('status', request('status')),
            )
            ->latest('updated_at')
            ->paginate(20)
            ->withQueryString();

        return view('admin.articles.index', compact('articles'));
    }

    public function create(): View
    {
        $admin = Auth::guard('admin')->user();
        abort_unless($admin instanceof Admin && $admin->can('create', Article::class), 403);

        return view('admin.articles.create', $this->formData());
    }

    public function aiDraft(Request $request, AiNewsDraftService $ai): JsonResponse
    {
        $admin = Auth::guard('admin')->user();
        abort_unless($admin instanceof Admin && $admin->hasPermission('articles.create'), 403);

        $validated = $request->validate([
            'topic' => ['required', 'string', 'min:5', 'max:2000'],
            'language' => ['nullable', 'string', 'max:8'],
        ]);

        try {
            $draft = $ai->generate(
                $validated['topic'],
                trim((string) ($validated['language'] ?? 'en')) ?: 'en',
            );

            return response()->json(['draft' => $draft]);
        } catch (Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function store(StoreArticleRequest $request, MediaLibraryUploader $uploader): RedirectResponse
    {
        $admin = Auth::guard('admin')->user();
        abort_unless($admin instanceof Admin, 403);
        $validated = $request->validated();

        $uploadedImage = $request->file('featured_image');

        if ($uploadedImage instanceof UploadedFile) {
            $validated['featured_media_id'] = $uploader->upload(
                $uploadedImage,
                $admin,
                $validated['featured_image_alt_text'] ?? $validated['title'],
                $validated['featured_image_credit'] ?? null,
                $validated['featured_image_credit_url'] ?? null,
            )->id;
        }

        $article = DB::transaction(function () use ($admin, $validated): Article {
            $article = Article::create($this->articleAttributes($validated, $admin));
            $this->syncRelations($article, $validated);

            return $article;
        });

        return redirect()
            ->route('admin.articles.edit', $article)
            ->with('status', 'News draft saved.');
    }

    public function edit(Article $article): View
    {
        $admin = Auth::guard('admin')->user();
        abort_unless($admin instanceof Admin && $admin->can('update', $article), 403);

        $article->load(['categories:id', 'tags:id']);

        return view('admin.articles.edit', [
            ...$this->formData($article),
            'article' => $article,
        ]);
    }

    public function update(
        UpdateArticleRequest $request,
        Article $article,
        MediaLibraryUploader $uploader,
    ): RedirectResponse {
        $admin = Auth::guard('admin')->user();
        abort_unless($admin instanceof Admin, 403);
        $validated = $request->validated();

        $uploadedImage = $request->file('featured_image');

        if ($uploadedImage instanceof UploadedFile) {
            $validated['featured_media_id'] = $uploader->upload(
                $uploadedImage,
                $admin,
                $validated['featured_image_alt_text'] ?? $validated['title'],
                $validated['featured_image_credit'] ?? null,
                $validated['featured_image_credit_url'] ?? null,
            )->id;
        }

        DB::transaction(function () use ($admin, $article, $validated): void {
            $attributes = $this->articleAttributes($validated, $admin, $article);
            unset($attributes['author_id']);

            $article->fill($attributes);

            if ($article->isDirty()) {
                $revisionFields = [
                    'title', 'slug', 'summary', 'key_points', 'body',
                    'meta_title', 'meta_description', 'focus_keyword', 'secondary_keywords',
                ];
                $snapshot = Arr::only($article->getOriginal(), $revisionFields);
                $snapshot['article_id'] = $article->id;
                $snapshot['admin_id'] = $admin->id;
                $snapshot['changes_summary'] = [
                    'updated_fields' => array_keys($article->getDirty()),
                ];

                ArticleRevision::create($snapshot);
            }

            $originalSlug = $article->getOriginal('slug');
            $article->save();
            $this->syncRelations($article, $validated);

            if ($originalSlug !== $article->slug) {
                SlugRedirect::updateOrCreate(
                    ['old_slug' => $originalSlug],
                    ['new_slug' => $article->slug, 'article_id' => $article->id],
                );
            }
        });

        return redirect()
            ->route('admin.articles.edit', $article->fresh())
            ->with('status', 'News changes saved.');
    }

    public function publish(Article $article): RedirectResponse
    {
        $admin = Auth::guard('admin')->user();
        abort_unless($admin instanceof Admin && $admin->can('publish', $article), 403);

        $article->update([
            'status' => 'published',
            'verified_by' => $admin->id,
            'verified_at' => now(),
            'published_at' => now(),
        ]);

        return redirect()
            ->route('admin.articles.index')
            ->with('status', 'News published.');
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(?Article $article = null): array
    {
        return [
            'categories' => Category::query()->active()->with('parent')->orderBy('sort_order')->orderBy('name')->get(),
            'tags' => Tag::query()->approved()->orderBy('name')->get(),
            'mediaItems' => Media::query()->latest()->limit(60)->get(),
            'selectedCategoryIds' => $article?->categories->modelKeys() ?? [],
            'selectedTagIds' => $article?->tags->modelKeys() ?? [],
        ];
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function articleAttributes(array $validated, Admin $admin, ?Article $article = null): array
    {
        $attributes = Arr::only($validated, [
            'title', 'summary', 'key_points', 'body', 'language', 'status',
            'primary_category_id', 'featured_media_id', 'meta_title', 'meta_description',
            'focus_keyword', 'secondary_keywords', 'breaking_until',
            'sponsor_name', 'sponsor_url', 'sponsor_image_url',
        ]);
        $slug = trim((string) ($validated['slug'] ?? ''));
        $attributes['slug'] = $this->uniqueSlug($slug !== '' ? $slug : $validated['title'], $article);
        $attributes['is_breaking'] = (bool) ($validated['is_breaking'] ?? false);
        $attributes['author_id'] = $admin->id;

        foreach (['key_points', 'secondary_keywords'] as $field) {
            if (isset($attributes[$field])) {
                $attributes[$field] = array_values(array_filter(
                    $attributes[$field],
                    static fn (string $value): bool => trim($value) !== '',
                ));
            }
        }

        return $attributes;
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function syncRelations(Article $article, array $validated): void
    {
        $categories = [];

        foreach ($validated['category_ids'] as $categoryId) {
            $categories[$categoryId] = ['is_primary' => (int) $categoryId === (int) $validated['primary_category_id']];
        }

        $article->categories()->sync($categories);

        $tagIds = array_map('intval', $validated['tag_ids'] ?? []);
        $rawNewTags = trim((string) ($validated['new_tags'] ?? ''));

        if ($rawNewTags !== '') {
            foreach (explode(',', $rawNewTags) as $tagName) {
                $name = trim($tagName);
                $slug = Str::slug($name);

                if ($name === '' || $slug === '') {
                    continue;
                }

                $tag = Tag::withTrashed()->firstOrNew(['slug' => $slug]);
                $tag->name = $tag->exists ? $tag->name : $name;
                $tag->is_approved = true;
                if ($tag->trashed()) {
                    $tag->restore();
                }
                $tag->save();

                $tagIds[] = (int) $tag->id;
            }
        }

        $tagChanges = $article->tags()->sync(array_values(array_unique($tagIds)));

        if ($tagChanges['attached'] !== []) {
            Tag::query()->whereIn('id', $tagChanges['attached'])->increment('usage_count');
        }

        if ($tagChanges['detached'] !== []) {
            Tag::query()->whereIn('id', $tagChanges['detached'])->decrement('usage_count');
        }
    }

    private function uniqueSlug(string $value, ?Article $article = null): string
    {
        $base = Str::slug($value) ?: (string) Str::uuid();
        $slug = $base;
        $suffix = 2;

        while (Article::withTrashed()
            ->where('slug', $slug)
            ->when($article, fn (Builder $query): Builder => $query->where('id', '<>', $article->getKey()))
            ->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }
}
