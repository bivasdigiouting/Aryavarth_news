<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['article_id', 'url', 'title', 'extracted_facts', 'similarity_score', 'is_primary'])]
class ArticleSource extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'similarity_score' => 'decimal:4',
            'is_primary' => 'boolean',
        ];
    }

    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class);
    }
}
