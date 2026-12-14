<?php

namespace App\Filament\Resources\Regions\Schemas;

use App\Support\MediaUrl;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class RegionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Region Name')
                    ->required()
                    ->maxLength(255)
                    ->unique(ignoreRecord: true),
                Toggle::make('is_popular')
                    ->label('Popular')
                    ->helperText('Show this region on the home page (up to 12, ordered by name).')
                    ->default(false),
                FileUpload::make('thumbnail')
                    ->label('Photo')
                    ->image()
                    ->imageEditor()
                    ->disk(config('filesystems.media_disk'))
                    ->directory('regions/thumbnails')
                    ->visibility('private')
                    ->fetchFileInformation(false)
                    ->getUploadedFileUsing(static fn (string $file): array => [
                        'name' => basename($file),
                        'size' => 0,
                        'type' => null,
                        'url' => MediaUrl::for($file),
                    ])
                    ->maxSize(4096),
            ]);
    }
}
