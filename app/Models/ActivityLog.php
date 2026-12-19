<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'log_name', 'event', 'subject_type', 'subject_id',
    'causer_type', 'causer_id', 'properties', 'ip_address', 'user_agent',
])]
class ActivityLog extends Model
{
    use HasFactory;

    protected $table = 'activity_logs';

    protected function casts(): array
    {
        return [
            'properties' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function subject()
    {
        return $this->morphTo();
    }

    public function causer()
    {
        return $this->morphTo();
    }

    public static function log(
        string $event,
        ?string $logName = null,
        $subject = null,
        $causer = null,
        array $properties = []
    ): self {
        return self::create([
            'log_name' => $logName,
            'event' => $event,
            'subject_type' => $subject ? get_class($subject) : null,
            'subject_id' => $subject?->getKey(),
            'causer_type' => $causer ? get_class($causer) : null,
            'causer_id' => $causer?->getKey(),
            'properties' => $properties,
            'ip_address' => request()?->ip(),
            'user_agent' => request()?->userAgent(),
        ]);
    }
}
