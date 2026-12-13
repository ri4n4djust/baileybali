<?php

namespace App\Filament\Resources\GuideArticles\Schemas;

use App\Support\MediaUrl;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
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

class GuideArticleForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Article')
                    ->schema([
                        TextInput::make('title')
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
                            ->required()
                            ->maxLength(255)
                            ->alphaDash()
                            ->unique(ignoreRecord: true),
                        Textarea::make('excerpt')
                            ->label('Excerpt')
                            ->rows(3)
                            ->maxLength(500)
                            ->columnSpanFull(),
                        RichEditor::make('body')
                            ->required()
                            ->fileAttachmentsDisk(config('filesystems.media_disk'))
                            ->fileAttachmentsDirectory('bali-now/articles')
                            ->fileAttachmentsVisibility('private')
                            ->columnSpanFull(),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),
                Section::make('Publishing')
                    ->schema([
                        Toggle::make('is_published')
                            ->label('Published')
                            ->helperText('Only published articles appear on the website.')
                            ->default(false),
                        DateTimePicker::make('published_at')
                            ->label('Publish date')
                            ->default(now())
                            ->helperText('Set a future date to schedule this article. Leave blank to publish immediately when enabled.'),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),
                Section::make('Featured Image')
                    ->schema([
                        FileUpload::make('thumbnail')
                            ->label('Article Thumbnail')
                            ->image()
                            ->imageEditor()
                            ->disk(config('filesystems.media_disk'))
                            ->directory('bali-now/thumbnails')
                            ->visibility('private')
                            ->fetchFileInformation(false)
                            ->getUploadedFileUsing(static fn (string $file): array => [
                                'name' => basename($file),
                                'size' => 0,
                                'type' => null,
                                'url' => MediaUrl::for($file),
                            ])
                            ->maxSize(4096),
                    ])
                    ->columnSpanFull(),
                SEOFields::make(),
                SEOSchemaFields::make(),
            ]);
    }
}
