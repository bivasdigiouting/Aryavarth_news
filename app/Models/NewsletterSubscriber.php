<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'email', 'name', 'is_confirmed', 'confirmation_token',
    'confirmed_at', 'unsubscribe_token', 'unsubscribed_at', 'preferences',
])]
class NewsletterSubscriber extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'is_confirmed' => 'boolean',
            'confirmed_at' => 'datetime',
            'unsubscribed_at' => 'datetime',
            'preferences' => 'array',
        ];
    }

    public function scopeConfirmed($query)
    {
        return $query->where('is_confirmed', true)->whereNull('unsubscribed_at');
    }
}
