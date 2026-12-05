<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

final class MediaUrl
{
    public static function for(string $path): string
    {
        $disk = Storage::disk(config('filesystems.media_disk'));

        if ($disk->providesTemporaryUrls()) {
            return $disk->temporaryUrl($path, now()->addHour());
        }

        return $disk->url($path);
    }
}
