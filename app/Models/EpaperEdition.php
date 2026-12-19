<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'title', 'slug', 'edition_date', 'region', 'edition_name',
    'cover_media_id', 'description', 'status', 'published_at',
    'allow_pdf_download', 'page_count',
])]
class EpaperEdition extends Model
{
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'edition_date' => 'date',
            'published_at' => 'datetime',
            'allow_pdf_download' => 'boolean',
            'page_count' => 'integer',
        ];
    }

    public function coverMedia(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'cover_media_id');
    }

    public function files(): HasMany
    {
        return $this->hasMany(EpaperFile::class, 'edition_id');
    }

    public function pages(): HasMany
    {
        return $this->hasMany(EpaperPage::class, 'edition_id')->orderBy('page_number');
    }

    public function guestPreviews(): HasMany
    {
        return $this->hasMany(EpaperGuestPreview::class, 'edition_id');
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function scopePublished($query)
    {
        return $query->where('status', 'published')
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    public function isPublished(): bool
    {
        return $this->status === 'published' && $this->published_at && $this->published_at->isPast();
    }
}
