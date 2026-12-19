<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'url', 'referrer', 'user_agent', 'hashed_ip', 'hit_count',
    'first_seen_at', 'last_seen_at',
])]
class NotFoundLog extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'hit_count' => 'integer',
            'first_seen_at' => 'datetime',
            'last_seen_at' => 'datetime',
        ];
    }

    public static function log(string $url, ?string $referrer = null, ?string $userAgent = null, ?string $hashedIp = null): void
    {
        $now = now();
        $log = self::query()->firstOrCreate(
            ['url' => mb_substr($url, 0, 255)],
            [
                'referrer' => $referrer,
                'user_agent' => $userAgent,
                'hashed_ip' => $hashedIp ?? hash_hmac('sha256', 'unknown', (string) config('app.key')),
                'hit_count' => 0,
                'first_seen_at' => $now,
                'last_seen_at' => $now,
            ],
        );

        $log->increment('hit_count', 1, [
            'referrer' => $referrer,
            'user_agent' => $userAgent,
            'hashed_ip' => $hashedIp ?? hash_hmac('sha256', 'unknown', (string) config('app.key')),
            'last_seen_at' => $now,
        ]);
    }
}
