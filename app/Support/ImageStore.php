<?php

namespace App\Support;

use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * Stores the app's photos (animals and stray reports) on the disk named by
 * config('filesystems.images_disk'): Azure Blob Storage in the cluster, a local
 * folder in development. Replaces the Cloudinary calls.
 *
 * What is stored in `image.image_path` is the blob path, WITH its extension,
 * e.g. "animal_images/animal_5_rex_dog_1.jpg". Browsers never talk to storage:
 * they request /media/{path} (see MediaController), which streams the blob.
 */
class ImageStore
{
    /** Folders the app writes to, and therefore the only ones /media/ will serve. */
    public const FOLDERS = ['animal_images', 'animals', 'reports'];

    public static function disk(): FilesystemAdapter
    {
        return Storage::disk(config('filesystems.images_disk'));
    }

    /** Store an uploaded file and return its path. Throws if the write fails. */
    public static function putUploaded(UploadedFile $file, string $folder, string $name): string
    {
        $extension = strtolower($file->guessExtension() ?: $file->getClientOriginalExtension() ?: 'jpg');
        $path = self::pathFor($folder, $name, $extension);

        self::disk()->putFileAs($folder, $file, basename($path));

        return $path;
    }

    /** Store a file that already exists on local disk (used by the seeders). */
    public static function putLocalFile(string $fullPath, string $folder, string $name): string
    {
        $extension = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION) ?: 'jpg');
        $path = self::pathFor($folder, $name, $extension);

        $stream = fopen($fullPath, 'r');
        try {
            self::disk()->writeStream($path, $stream);
        } finally {
            if (is_resource($stream)) {
                fclose($stream);
            }
        }

        return $path;
    }

    /** Remove a stored file. Failures are logged, never thrown (same as the old Cloudinary clean-up). */
    public static function delete(?string $path): void
    {
        if ($path === null || $path === '') {
            return;
        }

        try {
            self::disk()->delete($path);
        } catch (\Throwable $e) {
            Log::warning("Could not delete image {$path}: " . $e->getMessage());
        }
    }

    /**
     * Relative URL the browser uses, or null for a path /media/ would refuse
     * (for example an old Cloudinary id that has no file extension).
     */
    public static function url(?string $path): ?string
    {
        if (! self::isServable($path)) {
            return null;
        }

        return route('media.show', ['path' => $path], false);
    }

    /** True when the path is one this app wrote: known folder, safe characters, image extension. */
    public static function isServable(?string $path): bool
    {
        if ($path === null) {
            return false;
        }

        $folders = implode('|', self::FOLDERS);

        return (bool) preg_match('#^(' . $folders . ')/[A-Za-z0-9._-]+\.(jpe?g|png|gif|webp)$#i', $path);
    }

    private static function pathFor(string $folder, string $name, string $extension): string
    {
        // File names can come from users (original file name): keep them to safe characters.
        $safeName = trim(preg_replace('/[^A-Za-z0-9._-]+/', '_', $name), '._');
        $safeName = $safeName !== '' ? $safeName : 'image';

        return "{$folder}/{$safeName}.{$extension}";
    }
}
