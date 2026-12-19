<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'uuid', 'article_id', 'admin_id', 'type', 'model', 'prompt',
    'input_data', 'output_data', 'structured_output', 'prompt_tokens',
    'completion_tokens', 'total_tokens', 'cost_usd', 'status',
    'error_message', 'retry_count', 'completed_at',
])]
class AiGeneration extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'structured_output' => 'array',
            'prompt_tokens' => 'integer',
            'completion_tokens' => 'integer',
            'total_tokens' => 'integer',
            'cost_usd' => 'decimal:6',
            'retry_count' => 'integer',
            'completed_at' => 'datetime',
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

    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    public function scopeFailed($query)
    {
        return $query->where('status', 'failed');
    }
}
