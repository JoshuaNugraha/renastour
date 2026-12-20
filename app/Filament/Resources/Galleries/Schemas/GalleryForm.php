<?php

declare(strict_types=1);

namespace App\Filament\Resources\Galleries\Schemas;

use App\Enums\GalleryMediaType;
use App\Models\Gallery;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class GalleryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Informasi Gallery')
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    Select::make('category_id')
                        ->label('Kategori Gallery')
                        ->relationship('category', 'name')
                        ->searchable()
                        ->preload()
                        ->required(),
                    Select::make('media_type')
                        ->label('Tipe Media')
                        ->options(GalleryMediaType::class)
                        ->default(GalleryMediaType::Image)
                        ->required()
                        ->in(GalleryMediaType::values())
                        ->live(),
                    TextInput::make('title')
                        ->label('Judul Gallery')
                        ->required()
                        ->maxLength(255)
                        ->live(onBlur: true)
                        ->afterStateUpdated(static function (Get $get, Set $set, ?string $state, ?Gallery $record): void {
                            if ($record !== null && filled($get('slug'))) {
                                return;
                            }

                            $set('slug', Str::slug($state ?? ''));
                        })
                        ->placeholder('Contoh: Senja di Marina Bay Sands'),
                    TextInput::make('slug')
                        ->label('Slug')
                        ->required()
                        ->maxLength(255)
                        ->alphaDash()
                        ->unique(table: Gallery::class, column: 'slug', ignoreRecord: true)
                        ->placeholder('Contoh: senja-di-marina-bay-sands'),
                    TextInput::make('sequence')
                        ->label('Urutan Tampil')
                        ->integer()
                        ->minValue(0)
                        ->default(0)
                        ->required(),
                    Toggle::make('is_active')
                        ->label('Status Aktif')
                        ->default(true),
                    Toggle::make('is_wide')
                        ->label('Tampilan Lebar (Wide)')
                        ->default(false),
                    Textarea::make('description')
                        ->label('Deskripsi / Caption')
                        ->rows(3)
                        ->maxLength(500)
                        ->nullable()
                        ->columnSpanFull()
                        ->placeholder('Contoh: Suasana senja yang memukau di kawasan Marina Bay Sands, Singapura.'),
                ]),
            Section::make('Media Gallery & Alt Text')
                ->icon(Heroicon::OutlinedPhoto)
                ->columnSpanFull()
                ->schema([
                    SpatieMediaLibraryFileUpload::make('video')
                        ->label('File Video')
                        ->collection(Gallery::VIDEO_MEDIA_COLLECTION)
                        ->disk('public')
                        ->visibility('public')
                        ->acceptedFileTypes(['video/mp4', 'video/webm', 'video/quicktime'])
                        ->maxSize(51200)
                        ->required(static fn (Get $get): bool => self::isVideoSelected($get))
                        ->visible(static fn (Get $get): bool => self::isVideoSelected($get))
                        ->getUploadedFileUsing(static fn (SpatieMediaLibraryFileUpload $component, string $file): ?array => self::resolveUploadedMediaFile($component, $file, Gallery::VIDEO_MEDIA_COLLECTION)),
                    SpatieMediaLibraryFileUpload::make('image')
                        ->label(static fn (Get $get): string => self::isVideoSelected($get) ? 'Poster / Thumbnail Video (Opsional)' : 'File Foto')
                        ->collection(Gallery::MEDIA_COLLECTION)
                        ->disk('public')
                        ->visibility('public')
                        ->image()
                        ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                        ->maxSize(4096)
                        ->required(static fn (Get $get): bool => ! self::isVideoSelected($get))
                        ->nullable(static fn (Get $get): bool => self::isVideoSelected($get))
                        ->getUploadedFileUsing(static fn (SpatieMediaLibraryFileUpload $component, string $file): ?array => self::resolveUploadedMediaFile($component, $file, Gallery::MEDIA_COLLECTION)),
                    TextInput::make('alt')
                        ->label('Alt Text / Deskripsi Media')
                        ->required()
                        ->maxLength(160)
                        ->placeholder('Contoh: Senja Marina Bay Sands atau Highlight Wisata Singapura'),
                ]),
        ]);
    }

    private static function isVideoSelected(Get $get): bool
    {
        $mediaType = $get('media_type');

        if ($mediaType instanceof GalleryMediaType) {
            return $mediaType === GalleryMediaType::Video;
        }

        return $mediaType === GalleryMediaType::Video->value;
    }

    /**
     * @return ?array{name: mixed, size: mixed, type: mixed, url: string}
     */
    private static function resolveUploadedMediaFile(SpatieMediaLibraryFileUpload $component, string $file, string $collection): ?array
    {
        $record = $component->getRecord();

        if (! $record instanceof Gallery) {
            return null;
        }

        /** @var ?Media $media */
        $media = $record->getMedia($collection)
            ->first(static fn (Media $item): bool => strtolower((string) $item->uuid) === strtolower($file));

        if ($media === null) {
            return null;
        }

        $url = $media->getUrl();

        if ($media->disk === 'public') {
            $parsedPath = parse_url($url, PHP_URL_PATH);

            if (is_string($parsedPath) && $parsedPath !== '') {
                $url = $parsedPath;
            }
        }

        return [
            'name' => $media->getAttributeValue('name') ?? $media->getAttributeValue('file_name'),
            'size' => $media->getAttributeValue('size'),
            'type' => $media->getAttributeValue('mime_type'),
            'url' => Str::sanitizeUrl($url),
        ];
    }
}
