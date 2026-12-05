<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

trait CleansUpMediaFiles
{
    /**
     * @var array{thumbnail: string|null, gallery: array<string>}
     */
    private array $mediaPathsBeforeUpdate = [
        'thumbnail' => null,
        'gallery' => [],
    ];

    protected static function bootCleansUpMediaFiles(): void
    {
        static::updating(function ($model): void {
            $thumbnail = $model->getRawOriginal('thumbnail');

            $model->mediaPathsBeforeUpdate = [
                'thumbnail' => is_string($thumbnail) ? $thumbnail : null,
                'gallery' => self::decodeMediaPaths($model->getRawOriginal('gallery')),
            ];
        });

        static::updated(function ($model): void {
            $oldThumbnail = $model->mediaPathsBeforeUpdate['thumbnail'];
            $oldGallery = $model->mediaPathsBeforeUpdate['gallery'];
            $newThumbnail = is_string($model->thumbnail) ? $model->thumbnail : null;
            $newGallery = self::decodeMediaPaths($model->gallery);

            $removedPaths = array_diff(
                array_filter(array_merge(
                    $oldThumbnail ? [$oldThumbnail] : [],
                    $oldGallery,
                )),
                array_filter(array_merge(
                    $newThumbnail ? [$newThumbnail] : [],
                    $newGallery,
                )),
            );

            self::deleteMediaPaths($removedPaths);
        });

        static::deleted(function ($model): void {
            $thumbnail = is_string($model->thumbnail) ? $model->thumbnail : null;

            self::deleteMediaPaths(array_merge(
                $thumbnail ? [$thumbnail] : [],
                self::decodeMediaPaths($model->gallery),
            ));
        });
    }

    /**
     * @return array<string>
     */
    private static function decodeMediaPaths(mixed $paths): array
    {
        if (is_string($paths)) {
            $paths = json_decode($paths, true);
        }

        if (! is_array($paths)) {
            return [];
        }

        return array_values(array_filter(
            $paths,
            fn (mixed $path): bool => is_string($path) && $path !== '',
        ));
    }

    /**
     * @param  array<string>  $paths
     */
    private static function deleteMediaPaths(array $paths): void
    {
        $paths = array_values(array_unique(array_filter($paths)));

        if ($paths !== []) {
            Storage::disk(config('filesystems.media_disk'))->delete($paths);
        }
    }
}
