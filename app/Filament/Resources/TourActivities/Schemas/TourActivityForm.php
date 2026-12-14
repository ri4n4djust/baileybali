<?php

namespace App\Filament\Resources\TourActivities\Schemas;

use App\Models\CatalogTag;
use App\Support\MediaUrl;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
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

class TourActivityForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Activity Details')
                    ->description('Core details, region, and activity pricing.')
                    ->schema([
                        Select::make('region_id')
                            ->label('Region')
                            ->relationship('region', 'name')
                            ->searchable()
                            ->preload()
                            ->exists(table: 'regions', column: 'id')
                            ->required(),
                        TextInput::make('title')
                            ->label('Activity Name')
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
                        TextInput::make('duration')
                            ->label('Duration')
                            ->placeholder('e.g. Full day (10 hours)')
                            ->maxLength(255),
                        TextInput::make('price')
                            ->label('Regular Price')
                            ->numeric()
                            ->step(0.01)
                            ->minValue(0)
                            ->prefix('USD')
                            ->required(),
                        Select::make('catalog_tags')
                            ->label('Catalog Search Tags')
                            ->helperText('Pilih label yang digunakan untuk pencarian dan penawaran pada katalog.')
                            ->multiple()
                            ->options(fn (): array => CatalogTag::query()
                                ->active()
                                ->orderBy('sort_order')
                                ->orderBy('name')
                                ->pluck('name', 'slug')
                                ->all())
                            ->default([])
                            ->searchable()
                            ->columnSpanFull(),
                        Select::make('categories')
                            ->label('Categories')
                            ->multiple()
                            ->relationship(titleAttribute: 'name')
                            ->searchable()
                            ->preload()
                            ->columnSpanFull(),
                        Repeater::make('pricing_tiers')
                            ->label('Diskon Berdasarkan Jumlah Orang')
                            ->helperText('Tambahkan rentang peserta dan persentase diskon dari harga reguler.')
                            ->default([])
                            ->schema([
                                TextInput::make('min_people')
                                    ->label('Jumlah Minimum')
                                    ->numeric()
                                    ->integer()
                                    ->minValue(1)
                                    ->required(),
                                TextInput::make('max_people')
                                    ->label('Jumlah Maksimum')
                                    ->numeric()
                                    ->integer()
                                    ->minValue(1)
                                    ->required(),
                                TextInput::make('discount_percentage')
                                    ->label('Diskon')
                                    ->numeric()
                                    ->step(0.01)
                                    ->minValue(0)
                                    ->maxValue(100)
                                    ->suffix('%')
                                    ->required(),
                            ])
                            ->columns(3)
                            ->addActionLabel('Tambah Tingkat Diskon')
                            ->reorderable()
                            ->collapsible()
                            ->columnSpanFull(),
                        RichEditor::make('description')
                            ->label('Description')
                            ->fileAttachmentsDisk(config('filesystems.media_disk'))
                            ->fileAttachmentsDirectory('tour-activities/description')
                            ->fileAttachmentsVisibility('private')
                            ->columnSpanFull(),
                        TagsInput::make('inclusions')
                            ->label('Included')
                            ->placeholder('Add an inclusion or service')
                            ->reorderable(),
                        TagsInput::make('exclusions')
                            ->label('Not Included')
                            ->placeholder('Add an excluded cost or service')
                            ->reorderable(),
                        Repeater::make('itinerary')
                            ->label('Itinerary')
                            ->schema([
                                TextInput::make('time')
                                    ->label('Time / Day')
                                    ->maxLength(100),
                                TextInput::make('title')
                                    ->label('Activity')
                                    ->required()
                                    ->maxLength(255),
                                Textarea::make('description')
                                    ->label('Details')
                                    ->rows(2)
                                    ->columnSpanFull(),
                            ])
                            ->columns(2)
                            ->addActionLabel('Add activity')
                            ->collapsible()
                            ->reorderable()
                            ->columnSpanFull(),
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
                            ->directory('tour-activities/thumbnails')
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
                            ->directory('tour-activities/gallery')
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
