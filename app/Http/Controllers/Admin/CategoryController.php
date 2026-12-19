<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveCategoryRequest;
use App\Models\Admin;
use App\Models\Category;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class CategoryController extends Controller
{
    public function index(): View
    {
        $admin = Auth::guard('admin')->user();
        abort_unless($admin instanceof Admin && $admin->hasPermission('categories.manage'), 403);

        $categories = Category::query()
            ->with('parent')
            ->orderBy('parent_id')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(50);

        return view('admin.categories.index', compact('categories'));
    }

    public function create(): View
    {
        $this->authorizeAccess();

        return view('admin.categories.create', [
            'parents' => Category::query()->root()->active()->orderBy('sort_order')->get(),
        ]);
    }

    public function store(SaveCategoryRequest $request): RedirectResponse
    {
        $category = Category::create($this->attributes($request->validated()));

        return redirect()
            ->route('admin.categories.edit', $category)
            ->with('status', 'Category created.');
    }

    public function edit(Category $category): View
    {
        $this->authorizeAccess();

        return view('admin.categories.edit', [
            'category' => $category,
            'parents' => Category::query()
                ->root()
                ->active()
                ->where('id', '<>', $category->getKey())
                ->orderBy('sort_order')
                ->get(),
        ]);
    }

    public function update(SaveCategoryRequest $request, Category $category): RedirectResponse
    {
        $category->update($this->attributes($request->validated(), $category));

        return redirect()
            ->route('admin.categories.edit', $category->fresh())
            ->with('status', 'Category changes saved.');
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function attributes(array $validated, ?Category $category = null): array
    {
        $slug = $validated['slug'] ?? $validated['name'];
        $baseSlug = Str::slug($slug) ?: (string) Str::uuid();
        $candidate = $baseSlug;
        $suffix = 2;

        while (Category::withTrashed()
            ->where('slug', $candidate)
            ->when($category, fn (Builder $query): Builder => $query->where('id', '<>', $category->getKey()))
            ->exists()) {
            $candidate = $baseSlug.'-'.$suffix++;
        }

        return [
            'name' => $validated['name'],
            'slug' => $candidate,
            'parent_id' => $validated['parent_id'] ?? null,
            'description' => $validated['description'] ?? null,
            'meta_title' => $validated['meta_title'] ?? null,
            'meta_description' => $validated['meta_description'] ?? null,
            'show_in_menu' => (bool) ($validated['show_in_menu'] ?? false),
            'is_active' => (bool) ($validated['is_active'] ?? false),
            'sort_order' => $validated['sort_order'],
        ];
    }

    private function authorizeAccess(): void
    {
        $admin = Auth::guard('admin')->user();
        abort_unless($admin instanceof Admin && $admin->hasPermission('categories.manage'), 403);
    }
}
