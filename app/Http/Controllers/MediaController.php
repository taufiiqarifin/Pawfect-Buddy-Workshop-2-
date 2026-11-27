<?php

namespace App\Http\Controllers;

use App\Support\ImageStore;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Streams a stored photo to the browser. The storage account is private (no
 * public access, no keys), so the app reads each image with its own identity
 * and passes it through.
 */
class MediaController extends Controller
{
    private const CONTENT_TYPES = [
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'gif' => 'image/gif',
        'webp' => 'image/webp',
    ];

    public function show(string $path): StreamedResponse
    {
        abort_unless(ImageStore::isServable($path), 404);

        $disk = ImageStore::disk();

        try {
            abort_unless($disk->exists($path), 404);

            $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

            return $disk->response($path, null, [
                // Set here instead of trusting blob metadata.
                'Content-Type' => self::CONTENT_TYPES[$extension],
                'Cache-Control' => 'public, max-age=86400',
                'X-Content-Type-Options' => 'nosniff',
            ]);
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::error("Could not read image {$path}: " . $e->getMessage());
            abort(404);
        }
    }
}
