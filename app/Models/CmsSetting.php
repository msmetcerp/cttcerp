<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class CmsSetting extends Model
{
    protected $fillable = ['group', 'key', 'label', 'type', 'value', 'sort'];

    public static function getValue(string $key, mixed $default = null): mixed
    {
        $map = static::map();

        return array_key_exists($key, $map) && $map[$key] !== null && $map[$key] !== ''
            ? $map[$key]
            : $default;
    }

    /**
     * @return array<string, mixed>
     */
    public static function map(): array
    {
        return Cache::remember('cms.settings.map', 60, function () {
            return static::query()->pluck('value', 'key')->all();
        });
    }

    public static function putValue(string $key, mixed $value, array $meta = []): void
    {
        static::query()->updateOrCreate(
            ['key' => $key],
            array_merge([
                'value' => is_array($value) ? json_encode($value) : $value,
            ], $meta)
        );

        Cache::forget('cms.settings.map');
    }

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget('cms.settings.map'));
        static::deleted(fn () => Cache::forget('cms.settings.map'));
    }
}
