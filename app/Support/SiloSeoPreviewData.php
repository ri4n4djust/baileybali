<?php

namespace App\Support;

use Rankbeam\Seo\Filament\Support\SEOPreviewData;

final class SiloSeoPreviewData extends SEOPreviewData
{
    protected function toImageUrl(string $value): string
    {
        if ($this->isAbsoluteOrRooted($value)) {
            return $value;
        }

        try {
            return MediaUrl::for($value);
        } catch (\Throwable) {
            return $value;
        }
    }
}
