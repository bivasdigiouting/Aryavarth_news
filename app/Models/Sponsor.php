<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'name', 'slug', 'media_id', 'link_url', 'placement',
    'category_id', 'starts_at', 'ends_at', 'priority',
    'is_active', 'impression_limit', 'click_limit',
])]
class Sponsor extends Model
{
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'starts_at' => 'date',
            'ends_at' => 'date',
            'priority' => 'integer',
            'is_active' => 'boolean',
            'impression_limit' => 'integer',
            'click_limit' => 'integer',
        ];
    }

    public function media(): BelongsTo
    {
        return $this->belongsTo(Media::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function placements(): HasMany
    {
        return $this->hasMany(SponsorPlacement::class);
    }

    public function stats(): HasMany
    {
        return $this->hasMany(SponsorStat::class);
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

    public function scopeForPlacement($query, string $placement)
    {
        return $query->where('placement', $placement);
    }

    public function scopeForCategory($query, ?int $categoryId)
    {
        return $query->where(function ($q) use ($categoryId) {
            $q->whereNull('category_id');
            if ($categoryId) {
                $q->orWhere('category_id', $categoryId);
            }
        });
    }

    public function incrementImpression(): void
    {
        $this->increment('impressions');
        SponsorStat::incrementOrCreate($this->id, 'impressions');
    }

    public function incrementClick(): void
    {
        $this->increment('clicks');
        SponsorStat::incrementOrCreate($this->id, 'clicks');
    }
}
