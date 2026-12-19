<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'edition_id', 'original_filename', 'disk', 'path', 'mime_type',
    'file_size', 'type', 'status', 'error_message',
])]
class EpaperFile extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'file_size' => 'integer',
        ];
    }

    public function edition(): BelongsTo
    {
        return $this->belongsTo(EpaperEdition::class, 'edition_id');
    }

    public const TYPES = ['pdf', 'images', 'zip', 'word', 'powerpoint', 'opendocument', 'other'];

    public const STATUSES = ['uploaded', 'processing', 'completed', 'failed'];
}
