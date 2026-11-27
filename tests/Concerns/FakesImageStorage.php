<?php

namespace Tests\Concerns;

use Illuminate\Support\Facades\Storage;

/**
 * Photo uploads go through App\Support\ImageStore, which uses Laravel's Storage
 * facade, so Storage::fake() intercepts them: nothing touches Azure or the disk.
 * Replaces FakesCloudinary.
 */
trait FakesImageStorage
{
    protected function fakeImageStorage(): void
    {
        Storage::fake('images');
        config(['filesystems.images_disk' => 'images']);
    }
}
