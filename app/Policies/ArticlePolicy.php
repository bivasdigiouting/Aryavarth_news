<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\Article;

class ArticlePolicy
{
    public function viewAny(Admin $admin): bool
    {
        return $admin->hasPermission('articles.view');
    }

    public function view(Admin $admin, Article $article): bool
    {
        return $admin->hasPermission('articles.view');
    }

    public function create(Admin $admin): bool
    {
        return $admin->hasPermission('articles.create');
    }

    public function update(Admin $admin, Article $article): bool
    {
        return $admin->hasPermission('articles.edit-any')
            || (
                $article->status !== 'published'
                && $admin->hasPermission('articles.edit-own')
                && $article->author_id === $admin->id
            );
    }

    public function publish(Admin $admin, Article $article): bool
    {
        return $admin->hasPermission('articles.publish') && $article->status === 'review';
    }
}
