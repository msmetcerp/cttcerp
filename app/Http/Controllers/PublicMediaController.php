<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use League\Flysystem\PathTraversalDetected;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PublicMediaController extends Controller
{
    public function show(Request $request, string $path): StreamedResponse
    {
        try {
            abort_unless(Storage::disk('public')->exists($path), 404);

            return Storage::disk('public')->response($path, null, [
                'Cache-Control' => 'public, max-age=31536000',
            ]);
        } catch (PathTraversalDetected) {
            abort(404);
        }
    }
}
