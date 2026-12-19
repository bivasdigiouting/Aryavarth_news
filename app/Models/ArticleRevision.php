<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'article_id', 'admin_id', 'title', 'slug', 'summary', 'key_points',
    'body', 'meta_title', 'meta_description', 'focus_keyword',
    'secondary_keywords', 'changes_summary',
])]
class ArticleRevision extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'key_points' => 'array',
            'secondary_keywords' => 'array',
            'changes_summary' => 'array',
        ];
    }

    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class);
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class);
    }
}
