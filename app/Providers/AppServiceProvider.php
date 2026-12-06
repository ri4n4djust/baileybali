<?php

namespace App\Providers;

use App\Support\MediaUrl;
use App\Support\SiloSeoPreviewData;
use Filament\Forms\Components\FileUpload;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\ServiceProvider;
use Rankbeam\Seo\Filament\Forms\SEOFields;
use Rankbeam\Seo\Filament\Support\SEOPreviewData;
use Rankbeam\Seo\Models\SEOMeta;
use Illuminate\Support\Facades\URL; // <-- Tambahkan import ini

class AppServiceProvider extends ServiceProvider
{
    /**
     * @var array<int, string|null>
     */
    private static array $seoOgImagesBeforeUpdate = [];

    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(SEOPreviewData::class, SiloSeoPreviewData::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $mediaDisk = (string) config('filesystems.media_disk');

        config()->set('filament.default_filesystem_disk', $mediaDisk);

        SEOFields::modifyFieldUsing('og_image', function (FileUpload $field) use ($mediaDisk): FileUpload {
            return $field
                ->disk($mediaDisk)
                ->directory('seo/social-images')
                ->visibility('private')
                ->fetchFileInformation(false)
                ->getUploadedFileUsing(static fn (string $file): array => [
                    'name' => basename($file),
                    'size' => 0,
                    'type' => null,
                    'url' => MediaUrl::for($file),
                ]);
        });

        SEOMeta::updating(function (SEOMeta $meta): void {
            $oldImage = $meta->getRawOriginal('og_image');
            self::$seoOgImagesBeforeUpdate[spl_object_id($meta)] = is_string($oldImage) ? $oldImage : null;
        });

        SEOMeta::updated(function (SEOMeta $meta): void {
            $oldImage = self::$seoOgImagesBeforeUpdate[spl_object_id($meta)] ?? null;
            unset(self::$seoOgImagesBeforeUpdate[spl_object_id($meta)]);

            $newImage = is_string($meta->og_image) ? $meta->og_image : null;

            if ($oldImage !== null && $oldImage !== $newImage) {
                self::deleteSeoMediaPath($oldImage);
            }
        });

        SEOMeta::deleted(function (SEOMeta $meta): void {
            if (is_string($meta->og_image)) {
                self::deleteSeoMediaPath($meta->og_image);
            }
        });
        // Paksa semua URL menggunakan HTTPS jika diakses lewat proxy/domain live
        if (str_contains(config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }
    }

    private static function deleteSeoMediaPath(string $path): void
    {
        if ($path === '' || str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, '/')) {
            return;
        }

        Storage::disk(config('filesystems.media_disk'))->delete($path);
    }
}
