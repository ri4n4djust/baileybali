<?php

namespace App\Filament\Resources\Destinations\Schemas;

use App\Support\MediaUrl;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;
use Rankbeam\Seo\Filament\Forms\SEOFields;
use Rankbeam\Seo\Filament\Forms\SEOSchemaFields;

class DestinationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Destination Details')
                    ->schema([
                        TextInput::make('name')
                            ->label('Destination Name')
                            ->required()
                            ->maxLength(255)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (Get $get, Set $set, ?string $old, ?string $state): void {
                                if (($get('slug') ?? '') !== Str::slug($old)) {
                                    return;
                                }

                                $set('slug', Str::slug($state ?? ''));
                            }),
                        TextInput::make('slug')
                            ->label('Slug')
                            ->required()
                            ->maxLength(255)
                            ->alphaDash()
                            ->unique(ignoreRecord: true),
                        Select::make('region_id')
                            ->label('Region')
                            ->relationship('region', 'name')
                            ->searchable()
                            ->preload(),
                        Textarea::make('short_description')
                            ->label('Short Description')
                            ->rows(3)
                            ->columnSpanFull(),
                        RichEditor::make('description')
                            ->label('Description')
                            ->fileAttachmentsDisk(config('filesystems.media_disk'))
                            ->fileAttachmentsDirectory('destinations/description')
                            ->fileAttachmentsVisibility('private')
                            ->columnSpanFull(),
                        Toggle::make('is_featured')
                            ->label('Featured Destination')
                            ->default(false),
                        Toggle::make('is_active')
                            ->label('Active')
                            ->default(true),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),
                Section::make('Images')
                    ->schema([
                        FileUpload::make('thumbnail')
                            ->label('Thumbnail')
                            ->image()
                            ->imageEditor()
                            ->disk(config('filesystems.media_disk'))
                            ->directory('destinations/thumbnails')
                            ->visibility('private')
                            ->fetchFileInformation(false)
                            ->getUploadedFileUsing(static fn (string $file): array => [
                                'name' => basename($file),
                                'size' => 0,
                                'type' => null,
                                'url' => MediaUrl::for($file),
                            ])
                            ->maxSize(4096),
                        FileUpload::make('gallery')
                            ->label('Gallery')
                            ->image()
                            ->multiple()
                            ->reorderable()
                            ->disk(config('filesystems.media_disk'))
                            ->directory('destinations/gallery')
                            ->visibility('private')
                            ->fetchFileInformation(false)
                            ->getUploadedFileUsing(static fn (string $file): array => [
                                'name' => basename($file),
                                'size' => 0,
                                'type' => null,
                                'url' => MediaUrl::for($file),
                            ])
                            ->maxFiles(20)
                            ->maxSize(4096),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),
                SEOFields::make(),
                SEOSchemaFields::make(),
            ]);
    }
}
