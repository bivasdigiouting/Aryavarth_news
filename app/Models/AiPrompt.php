<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'name', 'slug', 'system_prompt', 'user_prompt_template',
    'variables', 'model', 'temperature', 'max_tokens', 'is_active', 'description',
])]
class AiPrompt extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'variables' => 'array',
            'temperature' => 'integer',
            'max_tokens' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
