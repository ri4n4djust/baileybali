<?php

namespace App\Filament\Resources\GuideArticles\Schemas;

use App\Models\GuideArticle;
use App\Support\MediaUrl;
use Filament\Forms\Components\DateTimePicker;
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
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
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
                Section::make('Article Gallery')
                    ->schema([
                        FileUpload::make('gallery')
                            ->label('Gallery Images')
                            ->image()
                            ->imageEditor()
                            ->multiple()
                            ->reorderable()
                            ->live()
                            ->afterStateUpdated(fn (Set $set) => $set('thumbnail_choice', null))
                            ->preventFilePathTampering()
                            ->disk(config('filesystems.media_disk'))
                            ->directory('bali-now/gallery')
                            ->visibility('private')
                            ->fetchFileInformation(false)
                            ->getUploadedFileUsing(static fn (string $file): array => [
                                'name' => basename($file),
                                'size' => 0,
                                'type' => null,
                                'url' => MediaUrl::for($file),
                            ])
                            ->maxSize(4096)
                            ->maxFiles(20),
                        Select::make('thumbnail_choice')
                            ->label('Article Thumbnail')
                            ->helperText('Select an image by its gallery order. Choose it again if you change the gallery.')
                            ->options(function (Get $get): array {
                                return collect($get('gallery') ?? [])
                                    ->values()
                                    ->mapWithKeys(function (mixed $image, int $index): array {
                                        $name = $image instanceof TemporaryUploadedFile
                                            ? $image->getClientOriginalName()
                                            : (is_string($image) ? basename($image) : '');

                                        return [(string) $index => ($index + 1).'. '.$name];
                                    })
                                    ->all();
                            })
                            ->afterStateHydrated(function (Select $component, ?GuideArticle $record): void {
                                $index = $record?->thumbnail === null
                                    ? false
                                    : array_search($record->thumbnail, $record->gallery ?? [], true);
                                $component->state($index === false ? null : (string) $index);
                            })
                            ->visible(fn (Get $get): bool => filled($get('gallery')))
                            ->in(fn (Get $get): array => array_map('strval', array_keys($get('gallery') ?? [])))
                            ->required(),
                    ])
                    ->columnSpanFull(),
                SEOFields::make(),
                SEOSchemaFields::make(),
            ]);
    }

    public static function prepareData(array $data): array
    {
        $gallery = array_values($data['gallery'] ?? []);
        $choice = $data['thumbnail_choice'] ?? null;

        if ($gallery !== [] && (! is_string($choice) && ! is_int($choice) || ! ctype_digit((string) $choice) || ! array_key_exists((int) $choice, $gallery))) {
            throw ValidationException::withMessages([
                'data.thumbnail_choice' => 'Select a thumbnail from the gallery.',
            ]);
        }

        $data['gallery'] = $gallery;
        $data['thumbnail'] = $gallery === [] ? null : $gallery[(int) $choice];
        unset($data['thumbnail_choice']);

        return $data;
    }
}
