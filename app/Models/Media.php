<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'uuid', 'original_filename', 'disk', 'path', 'mime_type',
    'file_size', 'width', 'height', 'alt_text', 'credit', 'credit_url',
    'responsive_paths', 'original_disk', 'original_path', 'uploaded_by',
])]
class Media extends Model
{
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'file_size' => 'integer',
            'width' => 'integer',
            'height' => 'integer',
            'responsive_paths' => 'array',
        ];
    }

    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'uploaded_by');
    }

    public function articles(): HasMany
    {
        return $this->hasMany(Article::class, 'featured_media_id');
    }

    public function epaperEditions(): HasMany
    {
        return $this->hasMany(EpaperEdition::class, 'cover_media_id');
    }

    public function epaperPages(): HasMany
    {
        return $this->hasMany(EpaperPage::class, 'media_id');
    }

    public function videoItems(): HasMany
    {
        return $this->hasMany(VideoItem::class, 'media_id');
    }

    public function getUrlAttribute(): string
    {
        return $this->diskUrl($this->path);
    }

    public function getThumbnailUrlAttribute(): string
    {
        if ($this->responsive_paths && isset($this->responsive_paths['thumbnail'])) {
            return $this->diskUrl($this->responsive_paths['thumbnail']);
        }

        return $this->url;
    }

    private function diskUrl(string $path): string
    {
        if ($this->disk === 'public') {
            return asset('storage/'.ltrim($path, '/'));
        }

        return Storage::disk($this->disk)->url($path);
    }
}
