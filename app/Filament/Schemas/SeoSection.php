<?php

declare(strict_types=1);

namespace App\Filament\Schemas;

use App\Enums\SeoRobots;
use App\Models\TourCategory;
use App\Services\SeoService;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class SeoSection
{
    public static function make(
        string $description = 'Atur metadata SEO (title, meta description, OpenGraph image, author, robots, dan canonical URL) untuk mesin pencari.',
        string $mediaCollection = TourCategory::SEO_IMAGE_MEDIA_COLLECTION,
    ): Section {
        return Section::make('Pengaturan SEO')
            ->description($description)
            ->icon(Heroicon::OutlinedMagnifyingGlass)
            ->collapsible()
            ->columns(2)
            ->columnSpanFull()
            ->schema([
                TextInput::make('seo.title')
                    ->label('SEO Title')
                    ->maxLength(255)
                    ->nullable()
                    ->helperText('Kosongkan untuk otomatis mengikuti nama. Disarankan 50–60 karakter.')
                    ->placeholder('Contoh: Paket Tour Singapore Terbaik'),
                TextInput::make('seo.author')
                    ->label('SEO Author')
                    ->maxLength(255)
                    ->nullable()
                    ->placeholder(SeoService::DEFAULT_AUTHOR),
                Textarea::make('seo.description')
                    ->label('Meta Description')
                    ->rows(3)
                    ->maxLength(500)
                    ->nullable()
                    ->helperText('Kosongkan untuk otomatis diambil dari deskripsi. Disarankan 120–160 karakter.')
                    ->columnSpanFull(),
                SpatieMediaLibraryFileUpload::make('seo_image')
                    ->label('SEO / OpenGraph Image')
                    ->collection($mediaCollection)
                    ->disk('public')
                    ->visibility('public')
                    ->image()
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                    ->maxSize(4096)
                    ->nullable()
                    ->getUploadedFileUsing(static function (SpatieMediaLibraryFileUpload $component, string $file): ?array {
                        $record = $component->getRecord();

                        if (! $record instanceof HasMedia) {
                            return null;
                        }

                        $collection = $component->getCollection() ?? 'default';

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
                    })
                    ->helperText('Opsional. Jika dikosongkan, sistem otomatis memakai gambar default destinasi.')
                    ->columnSpanFull(),
                Select::make('seo.robots')
                    ->label('Robots Directive')
                    ->options(SeoRobots::class)
                    ->in(SeoRobots::values())
                    ->nullable()
                    ->placeholder('Ikuti Default Sistem'),
                TextInput::make('seo.canonical_url')
                    ->label('Canonical URL')
                    ->maxLength(255)
                    ->nullable()
                    ->rules(['nullable', 'url:http,https'])
                    ->placeholder('Kosongkan untuk otomatis mengikuti URL halaman'),
            ]);
    }
}
