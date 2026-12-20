<?php

declare(strict_types=1);

namespace App\Filament\Resources\GalleryCategories\Schemas;

use App\Models\GalleryCategory;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class GalleryCategoryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Informasi Kategori Gallery')
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    TextInput::make('name')
                        ->label('Nama Kategori')
                        ->required()
                        ->maxLength(255)
                        ->unique(table: GalleryCategory::class, column: 'name', ignoreRecord: true)
                        ->live(onBlur: true)
                        ->afterStateUpdated(static function (Get $get, Set $set, ?string $state, ?GalleryCategory $record): void {
                            if ($record !== null && filled($get('slug'))) {
                                return;
                            }

                            $set('slug', Str::slug($state ?? ''));
                        })
                        ->placeholder('Contoh: Singapore'),
                    TextInput::make('slug')
                        ->label('Slug')
                        ->required()
                        ->maxLength(255)
                        ->alphaDash()
                        ->unique(table: GalleryCategory::class, column: 'slug', ignoreRecord: true)
                        ->placeholder('Contoh: singapore'),
                    TextInput::make('sequence')
                        ->label('Urutan Tampil')
                        ->integer()
                        ->minValue(0)
                        ->default(0)
                        ->required(),
                    Textarea::make('description')
                        ->label('Deskripsi Kategori')
                        ->rows(3)
                        ->maxLength(500)
                        ->nullable()
                        ->columnSpanFull()
                        ->placeholder('Contoh: Dokumentasi destinasi ikonik dan perjalanan peserta Renas Tour di Singapura.'),
                ]),
            Section::make('Gambar Sampul & Alt Text')
                ->icon(Heroicon::OutlinedPhoto)
                ->columnSpanFull()
                ->schema([
                    SpatieMediaLibraryFileUpload::make('cover_image')
                        ->label('Gambar Sampul Kategori (Opsional)')
                        ->collection(GalleryCategory::COVER_IMAGE_MEDIA_COLLECTION)
                        ->disk('public')
                        ->visibility('public')
                        ->image()
                        ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                        ->maxSize(4096)
                        ->nullable()
                        ->getUploadedFileUsing(static function (SpatieMediaLibraryFileUpload $component, string $file): ?array {
                            $record = $component->getRecord();

                            if (! $record instanceof GalleryCategory) {
                                return null;
                            }

                            /** @var ?Media $media */
                            $media = $record->getMedia(GalleryCategory::COVER_IMAGE_MEDIA_COLLECTION)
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
                        }),
                    TextInput::make('image_alt')
                        ->label('Alt Text Gambar Sampul')
                        ->maxLength(160)
                        ->nullable()
                        ->placeholder('Contoh: Gallery Perjalanan Singapore Renas Tour'),
                ]),
        ]);
    }
}
