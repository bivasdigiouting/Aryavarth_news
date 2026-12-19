<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

#[Fillable(['key', 'group', 'value', 'type', 'description', 'is_public'])]
#[Hidden(['value'])]
class Setting extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'is_public' => 'boolean',
        ];
    }

    public function getValueAttribute($value): mixed
    {
        return match ($this->type) {
            'integer' => (int) $value,
            'float' => (float) $value,
            'boolean' => filter_var($value, FILTER_VALIDATE_BOOLEAN),
            'json', 'array' => json_decode($value, true),
            'encrypted' => $value === null ? null : Crypt::decryptString($value),
            default => $value,
        };
    }

    public function setValueAttribute($value): void
    {
        $this->attributes['value'] = match ($this->type) {
            'json', 'array' => json_encode($value),
            'boolean' => filter_var($value, FILTER_VALIDATE_BOOLEAN) ? 'true' : 'false',
            'encrypted' => $value === null || $value === '' ? null : Crypt::encryptString((string) $value),
            default => (string) $value,
        };
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return self::query()->where('key', $key)->first()?->value ?? $default;
    }

    public static function set(string $key, mixed $value, string $group = 'general', string $type = 'string', string $description = '', bool $isPublic = false): void
    {
        $setting = self::query()->firstOrNew(['key' => $key]);
        $setting->group = $group;
        $setting->type = $type;
        $setting->value = $value;
        $setting->description = $description;
        $setting->is_public = $isPublic;
        $setting->save();
    }

    public static function getGroup(string $group): array
    {
        return self::query()
            ->where('group', $group)
            ->get()
            ->mapWithKeys(fn (self $setting): array => [$setting->key => $setting->value])
            ->all();
    }

    public static function getPublic(): array
    {
        return self::query()
            ->where('is_public', true)
            ->get()
            ->mapWithKeys(fn (self $setting): array => [$setting->key => $setting->value])
            ->all();
    }
}
