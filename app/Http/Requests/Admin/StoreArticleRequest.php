<?php

namespace App\Http\Requests\Admin;

use App\Models\Admin;
use App\Models\Article;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreArticleRequest extends FormRequest
{
    public function authorize(): bool
    {
        $admin = Auth::guard('admin')->user();

        return $admin instanceof Admin && $admin->can('create', Article::class);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:180'],
            'slug' => ['nullable', 'string', 'max:255', 'alpha_dash', Rule::unique('articles', 'slug')],
            'summary' => ['required', 'string', 'max:400'],
            'key_points' => ['nullable', 'array', 'max:5'],
            'key_points.*' => ['nullable', 'string', 'max:255'],
            'body' => ['required', 'string'],
            'language' => ['required', 'string', 'max:8'],
            'status' => ['required', Rule::in(['draft', 'review'])],
            'primary_category_id' => [
                'required',
                'integer',
                Rule::exists('categories', 'id')->whereNull('deleted_at')->where('is_active', true),
            ],
            'category_ids' => ['required', 'array', 'min:1'],
            'category_ids.*' => [
                'integer',
                'distinct',
                Rule::exists('categories', 'id')->whereNull('deleted_at')->where('is_active', true),
            ],
            'new_tags' => ['nullable', 'string', 'max:500'],
            'sponsor_name' => ['nullable', 'string', 'max:120'],
            'sponsor_url' => ['nullable', 'url', 'max:2048'],
            'sponsor_image_url' => ['nullable', 'url', 'max:2048'],
            'tag_ids' => ['nullable', 'array'],
            'tag_ids.*' => [
                'integer',
                'distinct',
                Rule::exists('tags', 'id')->whereNull('deleted_at')->where('is_approved', true),
            ],
            'featured_media_id' => [
                'nullable',
                'integer',
                Rule::exists('media', 'id')->whereNull('deleted_at'),
            ],
            'featured_image' => [
                'nullable',
                'file',
                'max:10240',
                'mimes:jpg,jpeg,png,gif,webp,heic,heif,avif,tif,tiff,bmp,svg',
                'extensions:jpg,jpeg,png,gif,webp,heic,heif,avif,tif,tiff,bmp,svg',
            ],
            'featured_image_alt_text' => ['nullable', 'string', 'max:255'],
            'featured_image_credit' => ['nullable', 'string', 'max:255'],
            'featured_image_credit_url' => ['nullable', 'url:https', 'max:2048'],
            'meta_title' => ['nullable', 'string', 'max:70'],
            'meta_description' => ['nullable', 'string', 'max:320'],
            'focus_keyword' => ['nullable', 'string', 'max:100'],
            'secondary_keywords' => ['nullable', 'array', 'max:10'],
            'secondary_keywords.*' => ['nullable', 'string', 'max:100'],
            'is_breaking' => ['sometimes', 'boolean'],
            'breaking_until' => ['nullable', 'date', 'after:now'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['primary_category_id', 'category_ids'])) {
                    return;
                }

                $categoryIds = array_map('intval', $this->input('category_ids', []));

                if (! in_array($this->integer('primary_category_id'), $categoryIds, true)) {
                    $validator->errors()->add('primary_category_id', 'The primary category must also be selected.');
                }
            },
        ];
    }
}
