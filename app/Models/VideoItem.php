<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'title', 'slug', 'type', 'source_url', 'embed_id',
    'media_id', 'position', 'is_active', 'starts_at', 'ends_at',
])]
class VideoItem extends Model
{
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'is_active' => 'boolean',
            'starts_at' => 'date',
            'ends_at' => 'date',
        ];
    }

    public function media(): BelongsTo
    {
        return $this->belongsTo(Media::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true)
            ->where(function ($q) {
                $q->whereNull('starts_at')->orWhere('starts_at', '<=', now());
            })
            ->where(function ($q) {
                $q->whereNull('ends_at')->orWhere('ends_at', '>=', now());
            });
    }

    public function scopeType($query, string $type)
    {
        return $query->where('type', $type);
    }

    public function getEmbedUrlAttribute(): ?string
    {
        return match ($this->type) {
            'youtube_video' => $this->embed_id
                ? "https://www.youtube.com/embed/{$this->embed_id}?rel=0"
                : null,
            'youtube_playlist' => $this->embed_id
                ? "https://www.youtube.com/embed/videoseries?list={$this->embed_id}&rel=0"
                : null,
            'x_post' => $this->source_url,
            'x_profile' => $this->source_url,
            default => null,
        };
    }

    public function getThumbnailUrlAttribute(): ?string
    {
        if ($this->media) {
            return $this->media->thumbnail_url;
        }

        if ($this->type === 'youtube_video' && $this->embed_id) {
            return "https://img.youtube.com/vi/{$this->embed_id}/maxresdefault.jpg";
        }

        return null;
    }
}
