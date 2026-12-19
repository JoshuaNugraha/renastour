<?php

declare(strict_types=1);

namespace App\Filament\Resources\Tours\Schemas;

use App\Models\Tour;
use App\Models\TourPhoto;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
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
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class TourForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Informasi Utama Tour')
                ->description('Data identitas paket tour, kategori destinasi, rute perjalanan, dan deskripsi.')
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    Select::make('category_id')
                        ->label('Kategori Tour')
                        ->relationship('category', 'name')
                        ->searchable()
                        ->preload()
                        ->required(),
                    TextInput::make('code')
                        ->label('Kode Tour')
                        ->required()
                        ->maxLength(50)
                        ->unique(table: Tour::class, column: 'code', ignoreRecord: true)
                        ->placeholder('Contoh: RNS-SG-001'),
                    TextInput::make('name')
                        ->label('Nama Paket Tour')
                        ->required()
                        ->maxLength(255)
                        ->unique(table: Tour::class, column: 'name', ignoreRecord: true)
                        ->live(onBlur: true)
                        ->afterStateUpdated(static function (Get $get, Set $set, ?string $state, ?Tour $record): void {
                            if ($record !== null && filled($get('slug'))) {
                                return;
                            }

                            $set('slug', Str::slug($state ?? ''));
                        })
                        ->placeholder('Contoh: Singapore Iconic Discovery 4H3M'),
                    TextInput::make('slug')
                        ->label('Slug')
                        ->required()
                        ->maxLength(255)
                        ->alphaDash()
                        ->unique(table: Tour::class, column: 'slug', ignoreRecord: true)
                        ->helperText('Otomatis dibuat dari nama paket tour.'),
                    TextInput::make('place_from')
                        ->label('Kota Keberangkatan')
                        ->required()
                        ->maxLength(255)
                        ->placeholder('Contoh: Jakarta'),
                    TextInput::make('place_to')
                        ->label('Destinasi Tujuan')
                        ->required()
                        ->maxLength(255)
                        ->placeholder('Contoh: Singapore'),
                    Textarea::make('description')
                        ->label('Deskripsi')
                        ->rows(4)
                        ->nullable()
                        ->columnSpanFull(),
                ]),
            Section::make('Jadwal, Durasi, Harga & Status')
                ->description('Atur jadwal dan harga default (opsional jika menggunakan daftar jadwal di tab Tour Variants) serta status aktif paket.')
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    Toggle::make('is_active')
                        ->label('Status Aktif')
                        ->default(true)
                        ->helperText('Tour nonaktif dipisahkan ke tab Tour Nonaktif. Tour yang sudah memiliki transaksi hanya dapat dinonaktifkan.')
                        ->columnSpanFull(),
                    DatePicker::make('date_from')
                        ->label('Tanggal Berangkat')
                        ->native(false)
                        ->displayFormat('d M Y')
                        ->live()
                        ->afterStateUpdated(static fn (Get $get, Set $set) => self::syncDurationFromDates($get, $set))
                        ->nullable()
                        ->required(static fn (Get $get): bool => filled($get('date_to'))),
                    DatePicker::make('date_to')
                        ->label('Tanggal Pulang')
                        ->native(false)
                        ->displayFormat('d M Y')
                        ->live()
                        ->afterStateUpdated(static fn (Get $get, Set $set) => self::syncDurationFromDates($get, $set))
                        ->afterOrEqual('date_from')
                        ->nullable()
                        ->required(static fn (Get $get): bool => filled($get('date_from'))),
                    TextInput::make('day')
                        ->label('Durasi (Hari)')
                        ->integer()
                        ->minValue(1)
                        ->nullable(),
                    TextInput::make('night')
                        ->label('Durasi (Malam)')
                        ->integer()
                        ->minValue(0)
                        ->nullable(),
                    TextInput::make('price_adult')
                        ->label('Harga Dewasa')
                        ->prefix('Rp')
                        ->numeric()
                        ->minValue(0)
                        ->nullable(),
                    TextInput::make('price_child')
                        ->label('Harga Anak')
                        ->prefix('Rp')
                        ->numeric()
                        ->minValue(0)
                        ->nullable(),
                ]),
            Section::make('Foto Tour')
                ->description('Upload satu atau beberapa foto paket tour menggunakan Spatie Media Library. Foto pertama menjadi gambar utama di katalog serta gambar SEO (OpenGraph). Setiap foto wajib memiliki Alt Text.')
                ->icon(Heroicon::OutlinedPhoto)
                ->columnSpanFull()
                ->schema([
                    Repeater::make('photos')
                        ->label('Daftar Foto Tour')
                        ->relationship('photos')
                        ->orderColumn('sequence')
                        ->helperText('Tambah, edit Alt Text, hapus, atau drag item untuk mengatur urutan galeri foto tour.')
                        ->addActionLabel('Tambah Foto')
                        ->reorderable()
                        ->reorderableWithDragAndDrop()
                        ->reorderableWithButtons()
                        ->collapsible()
                        ->cloneable(false)
                        ->defaultItems(0)
                        ->itemLabel(static fn (array $state): string => filled($state['alt'] ?? null)
                            ? (string) $state['alt']
                            : 'Foto Tour Baru')
                        ->columnSpanFull()
                        ->schema([
                            SpatieMediaLibraryFileUpload::make('image')
                                ->label('File Foto')
                                ->collection(TourPhoto::MEDIA_COLLECTION)
                                ->disk('public')
                                ->visibility('public')
                                ->image()
                                ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                                ->maxSize(4096)
                                ->required()
                                ->getUploadedFileUsing(static function (SpatieMediaLibraryFileUpload $component, string $file): ?array {
                                    $record = $component->getRecord();

                                    if (! $record instanceof TourPhoto) {
                                        return null;
                                    }

                                    /** @var ?Media $media */
                                    $media = $record->getMedia(TourPhoto::MEDIA_COLLECTION)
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
                            TextInput::make('alt')
                                ->label('Alt Text (Wajib untuk SEO)')
                                ->required()
                                ->maxLength(160)
                                ->placeholder('Contoh: Marina Bay Sands Singapura')
                                ->helperText('Deskripsi singkat isi foto agar terbaca oleh mesin pencari (SEO) dan screen reader.'),
                        ]),
                ]),
        ]);
    }

    private static function syncDurationFromDates(Get $get, Set $set): void
    {
        $rawDateFrom = $get('date_from');
        $rawDateTo = $get('date_to');

        if (blank($rawDateFrom) || blank($rawDateTo)) {
            return;
        }

        if (filled($get('day')) && filled($get('night'))) {
            return;
        }

        $dateFrom = Carbon::parse((string) $rawDateFrom)->startOfDay();
        $dateTo = Carbon::parse((string) $rawDateTo)->startOfDay();

        if ($dateTo->lt($dateFrom)) {
            return;
        }

        $nightCount = (int) $dateFrom->diffInDays($dateTo);

        if (blank($get('day'))) {
            $set('day', $nightCount + 1);
        }

        if (blank($get('night'))) {
            $set('night', $nightCount);
        }
    }
}
