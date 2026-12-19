<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['sponsor_id', 'date', 'impressions', 'clicks'])]
class SponsorStat extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'impressions' => 'integer',
            'clicks' => 'integer',
        ];
    }

    public function sponsor(): BelongsTo
    {
        return $this->belongsTo(Sponsor::class);
    }

    public static function incrementOrCreate(int $sponsorId, string $field): void
    {
        self::updateOrCreate(
            ['sponsor_id' => $sponsorId, 'date' => now()->toDateString()],
            [$field => \DB::raw("$field + 1")]
        );
    }
}
