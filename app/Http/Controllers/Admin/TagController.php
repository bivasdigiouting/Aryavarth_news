<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveTagRequest;
use App\Models\Admin;
use App\Models\Tag;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class TagController extends Controller
{
    public function index(): View
    {
        $admin = Auth::guard('admin')->user();
        abort_unless($admin instanceof Admin && $admin->hasPermission('tags.manage'), 403);

        $tags = Tag::query()->orderBy('name')->paginate(50);

        return view('admin.tags.index', compact('tags'));
    }

    public function create(): View
    {
        $this->authorizeAccess();

        return view('admin.tags.create');
    }

    public function store(SaveTagRequest $request): RedirectResponse
    {
        $tag = Tag::create($this->attributes($request->validated()));

        return redirect()
            ->route('admin.tags.edit', $tag)
            ->with('status', 'Tag created.');
    }

    public function edit(Tag $tag): View
    {
        $this->authorizeAccess();

        return view('admin.tags.edit', compact('tag'));
    }

    public function update(SaveTagRequest $request, Tag $tag): RedirectResponse
    {
        $tag->update($this->attributes($request->validated(), $tag));

        return redirect()
            ->route('admin.tags.edit', $tag->fresh())
            ->with('status', 'Tag changes saved.');
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function attributes(array $validated, ?Tag $tag = null): array
    {
        $slug = $validated['slug'] ?? $validated['name'];
        $baseSlug = Str::slug($slug) ?: (string) Str::uuid();
        $candidate = $baseSlug;
        $suffix = 2;

        while (Tag::withTrashed()
            ->where('slug', $candidate)
            ->when($tag, fn (Builder $query): Builder => $query->where('id', '<>', $tag->getKey()))
            ->exists()) {
            $candidate = $baseSlug.'-'.$suffix++;
        }

        return [
            'name' => $validated['name'],
            'slug' => $candidate,
            'description' => $validated['description'] ?? null,
            'is_approved' => (bool) ($validated['is_approved'] ?? false),
        ];
    }

    private function authorizeAccess(): void
    {
        $admin = Auth::guard('admin')->user();
        abort_unless($admin instanceof Admin && $admin->hasPermission('tags.manage'), 403);
    }
}
