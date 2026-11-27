<?php

namespace Database\Seeders\Concerns\Shared;

use App\Support\ImageStore;

/**
 * Uploads the seed photos (storage/app/public/<folder>/<file>) to the image
 * store, once each, and returns the stored path. Replaces UploadsCloudinaryImages.
 */
trait UploadsSeedImages
{
    private array $seedImageCache = [];

    private function uploadSeedImage(string $localPath): ?string
    {
        if (isset($this->seedImageCache[$localPath])) {
            return $this->seedImageCache[$localPath];
        }

        try {
            $fullPath = storage_path('app/public/' . $localPath);

            if (!file_exists($fullPath)) {
                $this->command->warn("  Image not found: {$localPath}");
                return null;
            }

            $path = ImageStore::putLocalFile($fullPath, dirname($localPath), pathinfo($localPath, PATHINFO_FILENAME));
            $this->seedImageCache[$localPath] = $path;

            return $path;

        } catch (\Exception $e) {
            $this->command->error("  Failed to upload {$localPath}: " . $e->getMessage());
            return null;
        }
    }
}
