<?php

namespace App\Filament\Resources\TourActivities\Schemas;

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
                    ->description('Core details, destination, and activity pricing.')
                    ->schema([
                        Select::make('destination_id')
                            ->label('Destination')
                            ->relationship('destination', 'name')
                            ->searchable()
                            ->preload()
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
                        TextInput::make('discount_price')
                            ->label('Discounted Price')
                            ->numeric()
                            ->step(0.01)
                            ->minValue(0)
                            ->maxValue(fn (Get $get): ?float => filled($get('price')) ? (float) $get('price') : null)
                            ->prefix('USD'),
                        RichEditor::make('description')
                            ->label('Description')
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
                            ->disk('public')
                            ->directory('tour-activities/thumbnails')
                            ->visibility('public')
                            ->maxSize(4096),
                        FileUpload::make('gallery')
                            ->label('Gallery')
                            ->image()
                            ->multiple()
                            ->reorderable()
                            ->disk('public')
                            ->directory('tour-activities/gallery')
                            ->visibility('public')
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
