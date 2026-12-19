<?php

namespace App\Http\Requests\Admin;

use App\Models\Admin;
use App\Models\Article;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class UpdateArticleRequest extends StoreArticleRequest
{
    public function authorize(): bool
    {
        $admin = Auth::guard('admin')->user();
        $article = $this->route('article');

        return $admin instanceof Admin
            && $article instanceof Article
            && $admin->can('update', $article);
    }

    public function rules(): array
    {
        $rules = parent::rules();
        $article = $this->route('article');

        if ($article instanceof Article) {
            $rules['slug'] = [
                'nullable',
                'string',
                'max:255',
                'alpha_dash',
                Rule::unique('articles', 'slug')->ignore($article->getKey()),
            ];
            $rules['status'] = ['required', Rule::in(['draft', 'review', $article->status])];
        }

        return $rules;
    }
}
