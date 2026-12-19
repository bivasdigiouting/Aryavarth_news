<?php

namespace App\Http\Requests\Admin;

use App\Models\Admin;
use App\Models\Category;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SaveCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        $admin = Auth::guard('admin')->user();

        return $admin instanceof Admin && $admin->hasPermission('categories.manage');
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $category = $this->route('category');
        $slugRule = Rule::unique('categories', 'slug');
        $parentRules = [
            'nullable',
            'integer',
            Rule::exists('categories', 'id')
                ->whereNull('deleted_at')
                ->whereNull('parent_id'),
        ];

        if ($category instanceof Category) {
            $slugRule->ignore($category->getKey());
            $parentRules[] = Rule::notIn([$category->getKey()]);
        }

        return [
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'alpha_dash', $slugRule],
            'parent_id' => $parentRules,
            'description' => ['nullable', 'string', 'max:2000'],
            'meta_title' => ['nullable', 'string', 'max:70'],
            'meta_description' => ['nullable', 'string', 'max:320'],
            'show_in_menu' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:9999'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $category = $this->route('category');
                $parentId = $this->integer('parent_id');

                if (! $category instanceof Category || $parentId === 0 || $validator->errors()->has('parent_id')) {
                    return;
                }

                $parent = Category::query()->find($parentId);

                while ($parent !== null) {
                    if ($parent->is($category)) {
                        $validator->errors()->add('parent_id', 'A category cannot be moved beneath one of its descendants.');

                        return;
                    }

                    $parent = $parent->parent;
                }
            },
        ];
    }
}
