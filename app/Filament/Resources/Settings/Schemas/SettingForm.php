<?php

declare(strict_types=1);

namespace App\Filament\Resources\Settings\Schemas;

use App\Enums\AvatarTone;
use App\Enums\EduIcon;
use App\Enums\PageKey;
use App\Models\HomeHero;
use App\Models\Page;
use App\Models\TourCategory;
use App\Rules\SafeLinkUrl;
use App\Services\HomeSettingService;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class SettingForm
{
    public static function configure(Schema $schema): Schema
    {
        $record = $schema->getRecord();
        $pageKey = $record instanceof Page ? $record->page : null;

        return $schema->components(match ($pageKey) {
            PageKey::Home => self::homeComponents(),
            PageKey::Footer => self::footerComponents(),
            default => [],
        });
    }

    /**
     * @return list<Component>
     */
    private static function homeComponents(): array
    {
        return [
            Tabs::make('Pengaturan Home')
                ->columnSpanFull()
                ->persistTabInQueryString()
                ->tabs([
                    Tab::make('Hero Slider')
                        ->icon(Heroicon::OutlinedPhoto)
                        ->schema([
                            Repeater::make('homeHeroes')
                                ->label('Daftar Hero Slider')
                                ->relationship('homeHeroes')
                                ->orderColumn('sequence')
                                ->helperText('Tambah, edit, hapus, atau drag item untuk mengatur urutan hero di halaman Home. Metadata SEO otomatis dibuat menggunakan laravel-seo.')
                                ->addActionLabel('Tambah Hero')
                                ->reorderable()
                                ->reorderableWithDragAndDrop()
                                ->reorderableWithButtons()
                                ->collapsible()
                                ->cloneable(false)
                                ->defaultItems(0)
                                ->itemLabel(static fn (array $state): string => filled($state['title'] ?? null)
                                    ? (string) $state['title']
                                    : 'Hero Baru')
                                ->columns(2)
                                ->columnSpanFull()
                                ->schema([
                                    SpatieMediaLibraryFileUpload::make('image')
                                        ->label('Gambar Hero')
                                        ->collection(HomeHero::MEDIA_COLLECTION)
                                        ->disk('public')
                                        ->visibility('public')
                                        ->image()
                                        ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                                        ->maxSize(4096)
                                        ->required()
                                        ->columnSpanFull()
                                        ->getUploadedFileUsing(static function (SpatieMediaLibraryFileUpload $component, string $file): ?array {
                                            $record = $component->getRecord();

                                            if (! $record instanceof HomeHero) {
                                                return null;
                                            }

                                            /** @var ?Media $media */
                                            $media = $record->getMedia(HomeHero::MEDIA_COLLECTION)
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
                                    TextInput::make('kicker')
                                        ->label('Label Atas (Kicker)')
                                        ->maxLength(120)
                                        ->nullable()
                                        ->placeholder('Contoh: Singapura • 4 Hari 3 Malam'),
                                    TextInput::make('image_alt')
                                        ->label('Alt Text Gambar')
                                        ->maxLength(160)
                                        ->nullable()
                                        ->placeholder('Contoh: Marina Bay Sands Singapura'),
                                    TextInput::make('title')
                                        ->label('Judul Utama')
                                        ->maxLength(160)
                                        ->required()
                                        ->columnSpanFull(),
                                    Textarea::make('caption')
                                        ->label('Deskripsi Singkat')
                                        ->rows(2)
                                        ->maxLength(500)
                                        ->nullable()
                                        ->columnSpanFull(),
                                ]),
                        ]),
                    Tab::make('Portal Grid')
                        ->icon(Heroicon::OutlinedSquares2x2)
                        ->schema([
                            Repeater::make('portal_items')
                                ->label('Portal Grid (3 Item Tetap)')
                                ->helperText('Pilih hingga 3 kategori tour. Jika ada slot yang dikosongkan, halaman Home otomatis menampilkannya sebagai kartu Call to Action statis agar selalu berjumlah 3 item.')
                                ->addable(false)
                                ->deletable(false)
                                ->reorderable(false)
                                ->minItems(HomeSettingService::PORTAL_SLOT_COUNT)
                                ->maxItems(HomeSettingService::PORTAL_SLOT_COUNT)
                                ->defaultItems(HomeSettingService::PORTAL_SLOT_COUNT)
                                ->grid(HomeSettingService::PORTAL_SLOT_COUNT)
                                ->columnSpanFull()
                                ->itemLabel(static fn (array $state): string => 'Portal '.(string) ($state['slot'] ?? ''))
                                ->schema([
                                    Hidden::make('slot')
                                        ->default(1),
                                    Select::make('tour_category_id')
                                        ->label('Kategori Tour')
                                        ->placeholder('Kosongkan (CTA Statis)')
                                        ->options(static fn (): array => TourCategory::query()
                                            ->orderBy('name')
                                            ->pluck('name', 'id')
                                            ->all())
                                        ->searchable()
                                        ->preload()
                                        ->nullable()
                                        ->distinct()
                                        ->disableOptionsWhenSelectedInSiblingRepeaterItems()
                                        ->exists(table: TourCategory::class, column: 'id'),
                                ]),
                        ]),
                    Tab::make('Edukasi Tour')
                        ->icon(Heroicon::OutlinedAcademicCap)
                        ->schema([
                            Section::make('Header Edukasi Tour')
                                ->columns(2)
                                ->columnSpanFull()
                                ->schema([
                                    TextInput::make('edu_band.title')
                                        ->label('Judul Bagian')
                                        ->maxLength(120)
                                        ->required(),
                                    TextInput::make('edu_band.title_highlight')
                                        ->label('Teks Sorotan (Highlight)')
                                        ->maxLength(80)
                                        ->nullable(),
                                    Textarea::make('edu_band.subtitle')
                                        ->label('Subjudul')
                                        ->rows(2)
                                        ->maxLength(300)
                                        ->nullable()
                                        ->columnSpanFull(),
                                ]),
                            Repeater::make('edu_band.items')
                                ->label('Daftar Poin Edukasi')
                                ->helperText('Tambah, edit, hapus, atau drag item untuk mengatur urutan kartu panduan di halaman Home.')
                                ->addActionLabel('Tambah Poin Edukasi')
                                ->reorderable()
                                ->reorderableWithDragAndDrop()
                                ->reorderableWithButtons()
                                ->collapsible()
                                ->cloneable(false)
                                ->defaultItems(0)
                                ->itemLabel(static fn (array $state): string => filled($state['title'] ?? null)
                                    ? (string) $state['title']
                                    : 'Poin Edukasi Baru')
                                ->columns(2)
                                ->columnSpanFull()
                                ->schema([
                                    Select::make('icon')
                                        ->label('Ikon')
                                        ->options(EduIcon::class)
                                        ->default(EduIcon::Passport->value)
                                        ->in(EduIcon::values())
                                        ->required(),
                                    TextInput::make('title')
                                        ->label('Judul')
                                        ->maxLength(120)
                                        ->required(),
                                    Textarea::make('description')
                                        ->label('Deskripsi')
                                        ->rows(3)
                                        ->maxLength(600)
                                        ->required()
                                        ->columnSpanFull(),
                                ]),
                        ]),
                    Tab::make('Testimoni')
                        ->icon(Heroicon::OutlinedChatBubbleLeftRight)
                        ->schema([
                            Section::make('Header Testimoni')
                                ->columns(2)
                                ->columnSpanFull()
                                ->schema([
                                    TextInput::make('testimonies.title')
                                        ->label('Judul Bagian')
                                        ->maxLength(120)
                                        ->required(),
                                    TextInput::make('testimonies.title_highlight')
                                        ->label('Teks Sorotan (Highlight)')
                                        ->maxLength(80)
                                        ->nullable(),
                                    Textarea::make('testimonies.subtitle')
                                        ->label('Subjudul')
                                        ->rows(2)
                                        ->maxLength(300)
                                        ->nullable()
                                        ->columnSpanFull(),
                                ]),
                            Repeater::make('testimonies.items')
                                ->label('Daftar Testimoni')
                                ->helperText('Tambah, edit, hapus, atau drag item untuk mengatur urutan testimoni di halaman Home.')
                                ->addActionLabel('Tambah Testimoni')
                                ->reorderable()
                                ->reorderableWithDragAndDrop()
                                ->reorderableWithButtons()
                                ->collapsible()
                                ->cloneable(false)
                                ->defaultItems(0)
                                ->itemLabel(static fn (array $state): string => filled($state['name'] ?? null)
                                    ? (string) $state['name']
                                    : 'Testimoni Baru')
                                ->columns(2)
                                ->columnSpanFull()
                                ->schema([
                                    TextInput::make('name')
                                        ->label('Nama Peserta')
                                        ->maxLength(120)
                                        ->required(),
                                    TextInput::make('tour_label')
                                        ->label('Nama Paket Tour')
                                        ->maxLength(160)
                                        ->nullable()
                                        ->placeholder('Contoh: Singapore Iconic Discovery 4H3M'),
                                    TextInput::make('initials')
                                        ->label('Inisial Avatar')
                                        ->maxLength(4)
                                        ->nullable()
                                        ->helperText('Kosongkan agar otomatis diambil dari nama.'),
                                    Select::make('avatar_tone')
                                        ->label('Warna Avatar')
                                        ->options(AvatarTone::class)
                                        ->default(AvatarTone::Azure->value)
                                        ->in(AvatarTone::values())
                                        ->required(),
                                    Textarea::make('quote')
                                        ->label('Isi Testimoni')
                                        ->rows(3)
                                        ->maxLength(1000)
                                        ->required()
                                        ->columnSpanFull(),
                                ]),
                        ]),
                ]),
        ];
    }

    /**
     * @return list<Component>
     */
    private static function footerComponents(): array
    {
        return [
            Tabs::make('Pengaturan Footer')
                ->columnSpanFull()
                ->persistTabInQueryString()
                ->tabs([
                    Tab::make('Kontak & Perusahaan')
                        ->icon(Heroicon::OutlinedBuildingOffice2)
                        ->schema([
                            Section::make('Informasi Kontak & Perusahaan')
                                ->description('Informasi utama yang ditampilkan pada footer dan tombol WhatsApp website.')
                                ->columns(2)
                                ->columnSpanFull()
                                ->schema([
                                    TextInput::make('email')
                                        ->label('Email')
                                        ->email()
                                        ->maxLength(255)
                                        ->required(),
                                    TextInput::make('whatsapp')
                                        ->label('WhatsApp')
                                        ->tel()
                                        ->maxLength(30)
                                        ->required()
                                        ->helperText('Contoh: +62 812-8800-9911 atau 6281288009911'),
                                    TextInput::make('phone')
                                        ->label('Phone')
                                        ->tel()
                                        ->maxLength(30)
                                        ->nullable()
                                        ->helperText('Contoh: +62 21-5550-1234'),
                                    Textarea::make('address')
                                        ->label('Address')
                                        ->rows(3)
                                        ->maxLength(1000)
                                        ->required()
                                        ->columnSpanFull(),
                                    Textarea::make('maps')
                                        ->label('Maps URL')
                                        ->rows(3)
                                        ->maxLength(2000)
                                        ->rules(['nullable', 'url:http,https'])
                                        ->nullable()
                                        ->columnSpanFull()
                                        ->helperText('Masukkan tautan Google Maps (diawali http:// atau https://).'),
                                    Textarea::make('about_us')
                                        ->label('About Us')
                                        ->rows(4)
                                        ->maxLength(2000)
                                        ->required()
                                        ->columnSpanFull(),
                                ]),
                            Section::make('Kolom Kontak & Jam Operasional')
                                ->columns(2)
                                ->columnSpanFull()
                                ->schema([
                                    TextInput::make('footer.contact.title')
                                        ->label('Judul Kolom')
                                        ->maxLength(80)
                                        ->required(),
                                    TextInput::make('footer.contact.operating_hours')
                                        ->label('Jam Operasional')
                                        ->maxLength(120)
                                        ->nullable()
                                        ->placeholder('Contoh: Senin – Sabtu, 09.00 – 18.00 WIB'),
                                ]),
                        ]),
                    Tab::make('Navigasi')
                        ->icon(Heroicon::OutlinedLink)
                        ->schema([
                            Section::make('Navigasi Footer')
                                ->description('Atur judul dan daftar tautan pada kolom navigasi footer.')
                                ->columnSpanFull()
                                ->schema([
                                    TextInput::make('footer.navigation.title')
                                        ->label('Judul Kolom')
                                        ->maxLength(80)
                                        ->required(),
                                    self::makeFooterLinkRepeater(
                                        name: 'footer.navigation.items',
                                        label: 'Daftar Tautan Navigasi',
                                        helperText: 'Tambah, edit, hapus, atau drag item untuk mengatur urutan tautan navigasi. Kosongkan untuk menyembunyikan kolom ini.',
                                        addActionLabel: 'Tambah Tautan',
                                        emptyItemLabel: 'Tautan Baru',
                                        urlPlaceholder: 'Contoh: /tours atau https://...',
                                    ),
                                ]),
                        ]),
                    Tab::make('Destinasi Populer')
                        ->icon(Heroicon::OutlinedMapPin)
                        ->schema([
                            Section::make('Destinasi Populer')
                                ->description('Atur judul dan daftar tautan destinasi pada footer.')
                                ->columnSpanFull()
                                ->schema([
                                    TextInput::make('footer.destinations.title')
                                        ->label('Judul Kolom')
                                        ->maxLength(80)
                                        ->required(),
                                    self::makeFooterLinkRepeater(
                                        name: 'footer.destinations.items',
                                        label: 'Daftar Tautan Destinasi',
                                        helperText: 'Tambah, edit, hapus, atau drag item untuk mengatur urutan destinasi populer. Kosongkan untuk menyembunyikan kolom ini.',
                                        addActionLabel: 'Tambah Destinasi',
                                        emptyItemLabel: 'Destinasi Baru',
                                        urlPlaceholder: 'Contoh: /tours?cat=Singapore atau /tour-detail',
                                    ),
                                ]),
                        ]),
                    Tab::make('Metode Pembayaran')
                        ->icon(Heroicon::OutlinedCreditCard)
                        ->schema([
                            Section::make('Metode Pembayaran')
                                ->description('Kosongkan daftar metode pembayaran jika ingin menyembunyikan baris ini di footer.')
                                ->columnSpanFull()
                                ->schema([
                                    TextInput::make('footer.payment.label')
                                        ->label('Label')
                                        ->maxLength(120)
                                        ->nullable()
                                        ->placeholder('Contoh: Metode Pembayaran Resmi:'),
                                    Repeater::make('footer.payment.methods')
                                        ->label('Daftar Metode Pembayaran')
                                        ->helperText('Tambah, edit, hapus, atau drag item untuk mengatur urutan metode pembayaran.')
                                        ->addActionLabel('Tambah Metode')
                                        ->reorderable()
                                        ->reorderableWithDragAndDrop()
                                        ->reorderableWithButtons()
                                        ->cloneable(false)
                                        ->defaultItems(0)
                                        ->grid(3)
                                        ->columnSpanFull()
                                        ->itemLabel(static fn (array $state): string => filled($state['name'] ?? null)
                                            ? (string) $state['name']
                                            : 'Metode Baru')
                                        ->schema([
                                            TextInput::make('name')
                                                ->label('Nama Metode')
                                                ->maxLength(40)
                                                ->required()
                                                ->placeholder('Contoh: BCA'),
                                        ]),
                                ]),
                        ]),
                    Tab::make('Baris Bawah')
                        ->icon(Heroicon::OutlinedDocumentText)
                        ->schema([
                            Section::make('Baris Bawah (Copyright)')
                                ->description('Teks hak cipta dan tagline di bagian paling bawah footer.')
                                ->columns(2)
                                ->columnSpanFull()
                                ->schema([
                                    TextInput::make('footer.bottom.copyright_text')
                                        ->label('Teks Copyright')
                                        ->maxLength(200)
                                        ->required()
                                        ->placeholder('Contoh: © 2026 PT Renas Tour & Travel. Seluruh hak cipta dilindungi.'),
                                    TextInput::make('footer.bottom.tagline')
                                        ->label('Tagline / Daftar Destinasi')
                                        ->maxLength(160)
                                        ->nullable()
                                        ->placeholder('Contoh: Singapura • Thailand • Vietnam'),
                                ]),
                        ]),
                ]),
        ];
    }

    private static function makeFooterLinkRepeater(
        string $name,
        string $label,
        string $helperText,
        string $addActionLabel,
        string $emptyItemLabel,
        string $urlPlaceholder,
    ): Repeater {
        return Repeater::make($name)
            ->label($label)
            ->helperText($helperText)
            ->addActionLabel($addActionLabel)
            ->reorderable()
            ->reorderableWithDragAndDrop()
            ->reorderableWithButtons()
            ->collapsible()
            ->cloneable(false)
            ->defaultItems(0)
            ->columns(2)
            ->columnSpanFull()
            ->itemLabel(static fn (array $state): string => filled($state['label'] ?? null)
                ? (string) $state['label']
                : $emptyItemLabel)
            ->schema([
                TextInput::make('label')
                    ->label('Label Tautan')
                    ->maxLength(80)
                    ->required(),
                TextInput::make('url')
                    ->label('URL')
                    ->maxLength(255)
                    ->required()
                    ->rules(['required', new SafeLinkUrl])
                    ->placeholder($urlPlaceholder),
            ]);
    }
}
