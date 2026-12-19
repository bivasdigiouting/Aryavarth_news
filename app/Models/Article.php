<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'title', 'slug', 'summary', 'key_points', 'body', 'language',
    'status', 'primary_category_id', 'author_id', 'featured_media_id',
    'meta_title', 'meta_description', 'focus_keyword', 'secondary_keywords',
    'is_breaking', 'breaking_until', 'verified_by', 'verified_at', 'published_at',
    'trending_score', 'seo_checklist', 'view_count', 'unique_view_count',
    'reaction_count', 'comment_count', 'share_count',
    'enable_sponsors', 'enable_youtube', 'enable_x',
    'sponsor_name', 'sponsor_url', 'sponsor_image_url',
])]
class Article extends Model
{
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'key_points' => 'array',
            'secondary_keywords' => 'array',
            'seo_checklist' => 'array',
            'is_breaking' => 'boolean',
            'breaking_until' => 'datetime',
            'verified_at' => 'datetime',
            'published_at' => 'datetime',
            'trending_score' => 'decimal:4',
            'view_count' => 'integer',
            'unique_view_count' => 'integer',
            'reaction_count' => 'integer',
            'comment_count' => 'integer',
            'share_count' => 'integer',
            'enable_sponsors' => 'boolean',
            'enable_youtube' => 'boolean',
            'enable_x' => 'boolean',
        ];
    }

    public function primaryCategory(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'primary_category_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'author_id');
    }

    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'verified_by');
    }

    public function featuredMedia(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'featured_media_id');
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'article_category', 'article_id', 'category_id')
            ->withPivot('is_primary')
            ->withTimestamps();
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'article_tag', 'article_id', 'tag_id')
            ->withTimestamps();
    }

    public function sources(): HasMany
    {
        return $this->hasMany(ArticleSource::class);
    }

    public function primarySource(): HasMany
    {
        return $this->sources()->where('is_primary', true);
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(ArticleRevision::class)->latest();
    }

    public function reactions(): HasMany
    {
        return $this->hasMany(Reaction::class);
    }

    public function ratings(): HasMany
    {
        return $this->hasMany(ArticleRating::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    public function approvedComments(): HasMany
    {
        return $this->comments()->where('is_approved', true)->where('is_hidden', false);
    }

    public function bookmarks(): HasMany
    {
        return $this->hasMany(Bookmark::class);
    }

    public function shares(): HasMany
    {
        return $this->hasMany(Share::class);
    }

    public function views(): HasMany
    {
        return $this->hasMany(ArticleView::class);
    }

    public function dailyStats(): HasMany
    {
        return $this->hasMany(ArticleDailyStat::class);
    }

    public function slugRedirects(): HasMany
    {
        return $this->hasMany(SlugRedirect::class);
    }

    public function aiGenerations(): HasMany
    {
        return $this->hasMany(AiGeneration::class);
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

    public function scopeBreaking($query)
    {
        return $query->where('is_breaking', true)
            ->where(function ($q) {
                $q->whereNull('breaking_until')
                    ->orWhere('breaking_until', '>', now());
            });
    }

    public function scopeScheduled($query)
    {
        return $query->where('status', 'scheduled')
            ->where('published_at', '>', now());
    }

    public function scopeTrending($query)
    {
        return $query->published()->orderByDesc('trending_score');
    }

    public function scopeByLanguage($query, string $language = 'en')
    {
        return $query->where('language', $language);
    }

    public function isPublished(): bool
    {
        return $this->status === 'published' && $this->published_at && $this->published_at->isPast();
    }

    public function isBreaking(): bool
    {
        return $this->is_breaking && (! $this->breaking_until || $this->breaking_until->isFuture());
    }

    public function getCanonicalUrl(): string
    {
        return route('news.show', $this->slug);
    }

    public function incrementViewCount(): void
    {
        $this->increment('view_count');
    }

    public function incrementUniqueViewCount(): void
    {
        $this->increment('unique_view_count');
    }

    public function recalculateCounts(): void
    {
        $this->reaction_count = $this->reactions()->count();
        $this->comment_count = $this->approvedComments()->count();
        $this->share_count = $this->shares()->count();
        $this->saveQuietly();
    }
}
