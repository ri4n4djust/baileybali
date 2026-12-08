<?php

namespace App\Filament\Resources\Daytrips\Schemas;

use App\Models\CatalogTag;
use App\Models\Destination;
use App\Models\TourActivity;
use App\Support\MediaUrl;
use Closure;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\MorphToSelect;
use Filament\Forms\Components\MorphToSelect\Type;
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

class DaytripForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Package Details')
                    ->description('Set the day trip details and pricing.')
                    ->schema([
                        TextInput::make('title')
                            ->label('Package Name')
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
                            ->placeholder('e.g. 1 day')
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
                        Toggle::make('car_charter_enabled')
                            ->label('Offer car charter only')
                            ->helperText('Includes car, driver, fuel, and mineral water. Tickets and activities are excluded.')
                            ->default(false)
                            ->live(),
                        Repeater::make('car_charter_rates')
                            ->label('Car charter prices by traveler count')
                            ->helperText('Enter the total price per vehicle in USD. Unlisted traveler counts require a quote.')
                            ->default([])
                            ->visible(fn (Get $get): bool => (bool) $get('car_charter_enabled'))
                            ->schema([
                                TextInput::make('min_people')
                                    ->label('Minimum travelers')
                                    ->numeric()->integer()->minValue(1)->maxValue(30)->required(),
                                TextInput::make('max_people')
                                    ->label('Maximum travelers')
                                    ->numeric()->integer()->minValue(1)->maxValue(30)->required(),
                                TextInput::make('price')
                                    ->label('Price per vehicle')
                                    ->numeric()->minValue(0)->maxValue(9999999999.99)->step(0.01)->prefix('USD')->required(),
                            ])
                            ->rules([
                                fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                                    if (! is_array($value)) {
                                        return;
                                    }

                                    $ranges = [];
                                    foreach ($value as $rate) {
                                        if (! is_array($rate) || ! isset($rate['min_people'], $rate['max_people'])) {
                                            continue;
                                        }
                                        $min = (int) $rate['min_people'];
                                        $max = (int) $rate['max_people'];
                                        if ($min > $max) {
                                            $fail('The minimum travelers must not exceed the maximum.');

                                            return;
                                        }
                                        foreach ($ranges as [$otherMin, $otherMax]) {
                                            if ($min <= $otherMax && $max >= $otherMin) {
                                                $fail('Car charter traveler ranges must not overlap.');

                                                return;
                                            }
                                        }
                                        $ranges[] = [$min, $max];
                                    }
                                },
                            ])
                            ->columns(3)
                            ->addActionLabel('Add car charter price')
                            ->collapsible()
                            ->columnSpanFull(),
                        RichEditor::make('description')
                            ->label('Package Description')
                            ->fileAttachmentsDisk(config('filesystems.media_disk'))
                            ->fileAttachmentsDirectory('daytrips/description')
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
                    ])
                    ->columns(2)
                    ->columnSpanFull(),
                Section::make('Itinerary')
                    ->description('Add destinations, tour activities, or custom text in the order they appear in the itinerary.')
                    ->schema([
                        Repeater::make('items')
                            ->label('Itinerary')
                            ->relationship()
                            ->schema([
                                MorphToSelect::make('itemable')
                                    ->label('Destination or Activity')
                                    ->types([
                                        Type::make(Destination::class)
                                            ->label('Destination')
                                            ->titleAttribute('name'),
                                        Type::make(TourActivity::class)
                                            ->label('Tour Activity')
                                            ->titleAttribute('title'),
                                    ])
                                    ->searchable()
                                    ->preload()
                                    ->required(fn (Get $get): bool => blank($get('title')))
                                    ->live()
                                    ->columnSpanFull(),
                                TextInput::make('title')
                                    ->label('Custom itinerary title')
                                    ->helperText('Enter a title for a text-only item, or leave it blank to use the selected destination or activity name.')
                                    ->required(fn (Get $get): bool => blank($get('itemable_type')) || blank($get('itemable_id')))
                                    ->maxLength(255)
                                    ->live(onBlur: true)
                                    ->columnSpanFull(),
                                TextInput::make('time')
                                    ->label('Time / Day')
                                    ->placeholder('e.g. 08:00 or Day 1')
                                    ->maxLength(255),
                                Textarea::make('notes')
                                    ->label('Notes')
                                    ->rows(2),
                            ])
                            ->columns(2)
                            ->addActionLabel('Add itinerary item')
                            ->minItems(1)
                            ->orderColumn('sort_order')
                            ->reorderable()
                            ->collapsible()
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull(),
                Section::make('Images')
                    ->schema([
                        FileUpload::make('thumbnail')
                            ->label('Thumbnail')
                            ->image()
                            ->imageEditor()
                            ->disk(config('filesystems.media_disk'))
                            ->directory('daytrips/thumbnails')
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
                            ->directory('daytrips/gallery')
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
                Toggle::make('is_active')
                    ->label('Active')
                    ->default(true),
                SEOFields::make(),
                SEOSchemaFields::make(),
            ]);
    }
}
