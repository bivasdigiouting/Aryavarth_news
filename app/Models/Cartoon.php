<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['title', 'image_path', 'short_story', 'is_active', 'posted_at'])]
class Cartoon extends Model
{
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'posted_at' => 'datetime',
        ];
    }

    public function getImageUrlAttribute(): string
    {
        return asset('storage/'.ltrim($this->image_path, '/'));
    }
}
