<?php

namespace App\Infrastructure\Storage;

use App\Domain\Shared\RuleViolation;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;

final class MediaDisk
{
    /** A photo saved where files are erased would leave a broken image in the store. */
    public static function forUploads(): Filesystem
    {
        if (! config('store.keeps_uploads')) {
            throw new RuleViolation('This public demo does not keep new photos.');
        }

        return Storage::disk(config('store.media_disk'));
    }
}
