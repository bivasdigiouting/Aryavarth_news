<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'article_id', 'date', 'views', 'unique_views', 'reactions',
    'comments', 'shares', 'avg_read_time_seconds',
    'referrer_breakdown', 'device_breakdown', 'country_breakdown', 'state_breakdown',
])]
class ArticleDailyStat extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'views' => 'integer',
            'unique_views' => 'integer',
            'reactions' => 'integer',
            'comments' => 'integer',
            'shares' => 'integer',
            'avg_read_time_seconds' => 'integer',
            'referrer_breakdown' => 'array',
            'device_breakdown' => 'array',
            'country_breakdown' => 'array',
            'state_breakdown' => 'array',
        ];
    }

    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class);
    }
}
