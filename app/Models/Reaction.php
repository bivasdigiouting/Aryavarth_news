<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['article_id', 'user_id', 'type'])]
class Reaction extends Model
{
    use HasFactory;

    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public const TYPES = ['like', 'love', 'wow', 'sad', 'angry'];

    public static function getTypeLabel(string $type): string
    {
        return match ($type) {
            'like' => 'Like',
            'love' => 'Love',
            'wow' => 'Wow',
            'sad' => 'Sad',
            'angry' => 'Angry',
            default => ucfirst($type),
        };
    }
}
