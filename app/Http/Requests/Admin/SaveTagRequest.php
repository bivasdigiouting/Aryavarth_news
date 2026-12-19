<?php

namespace App\Http\Requests\Admin;

use App\Models\Admin;
use App\Models\Tag;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class SaveTagRequest extends FormRequest
{
    public function authorize(): bool
    {
        $admin = Auth::guard('admin')->user();

        return $admin instanceof Admin && $admin->hasPermission('tags.manage');
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $tag = $this->route('tag');
        $slugRule = Rule::unique('tags', 'slug');

        if ($tag instanceof Tag) {
            $slugRule->ignore($tag->getKey());
        }

        return [
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'alpha_dash', $slugRule],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_approved' => ['sometimes', 'boolean'],
        ];
    }
}
