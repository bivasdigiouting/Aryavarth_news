<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'edition_id', 'page_number', 'media_id', 'thumbnail_media_id', 'label',
])]
class EpaperPage extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'page_number' => 'integer',
        ];
    }

    public function edition(): BelongsTo
    {
        return $this->belongsTo(EpaperEdition::class, 'edition_id');
    }

    public function media(): BelongsTo
    {
        return $this->belongsTo(Media::class);
    }

    public function thumbnailMedia(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'thumbnail_media_id');
    }

    public function getImageUrlAttribute(): string
    {
        return $this->media?->url ?? '';
    }

    public function getThumbnailUrlAttribute(): string
    {
        return $this->thumbnailMedia?->url ?? $this->media?->thumbnail_url ?? '';
    }
}
