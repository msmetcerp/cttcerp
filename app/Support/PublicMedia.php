<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

class PublicMedia
{
    public static function url(?string $path): ?string
    {
        if (blank($path)) {
            return null;
        }

        $path = str_replace('\\', '/', $path);
        $path = ltrim($path, '/');

        foreach (['storage/', 'media/'] as $prefix) {
            if (str_starts_with($path, $prefix)) {
                $path = substr($path, strlen($prefix));
            }
        }

        return route('media.public', ['path' => $path], absolute: true);
    }

    public static function exists(?string $path): bool
    {
        if (blank($path)) {
            return false;
        }

        $path = ltrim(str_replace('\\', '/', $path), '/');

        foreach (['storage/', 'media/'] as $prefix) {
            if (str_starts_with($path, $prefix)) {
                $path = substr($path, strlen($prefix));
            }
        }

        return Storage::disk('public')->exists($path);
    }
}
