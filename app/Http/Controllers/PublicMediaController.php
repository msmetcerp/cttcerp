<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use League\Flysystem\PathTraversalDetected;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PublicMediaController extends Controller
{
    public function show(Request $request, string $path): BinaryFileResponse
    {
        $path = $this->normalizePath($path);

        try {
            abort_unless(Storage::disk('public')->exists($path), 404);

            $absolutePath = Storage::disk('public')->path($path);
            $mimeType = Storage::disk('public')->mimeType($path) ?: 'application/octet-stream';

            return response()->file($absolutePath, [
                'Content-Type' => $mimeType,
                'Cache-Control' => 'public, max-age=31536000',
            ]);
        } catch (PathTraversalDetected) {
            abort(404);
        }
    }

    protected function normalizePath(string $path): string
    {
        $path = str_replace('\\', '/', $path);
        $path = ltrim($path, '/');

        foreach (['storage/', 'media/'] as $prefix) {
            if (str_starts_with($path, $prefix)) {
                $path = substr($path, strlen($prefix));
            }
        }

        return $path;
    }
}
