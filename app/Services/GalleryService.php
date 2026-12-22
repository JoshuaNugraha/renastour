<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\GalleryMediaType;
use App\Models\Gallery;
use App\Models\GalleryCategory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class GalleryService
{
    public const string DEFAULT_SOURCE_DIRECTORY = GalleryCategoryService::DEFAULT_SOURCE_DIRECTORY;

    /**
     * Curated gallery item metadata keyed by "{category_slug}/{file_name}".
     *
     * @var array<string, array{
     *     title: string,
     *     slug: string,
     *     location: string,
     *     alt: string,
     *     description: string,
     *     is_wide: bool
     * }>
     */
    public const array ITEM_METADATA = [
        'dubai/01-desert-safari-dubai.jpg' => [
            'title' => 'Desert Safari Gurun Pasir Dubai',
            'slug' => 'desert-safari-gurun-pasir-dubai',
            'location' => 'Dubai, Uni Emirat Arab',
            'alt' => 'Rombongan peserta Renas Tour di Desert Safari Dubai',
            'description' => 'Momen kebersamaan rombongan peserta Renas Tour menikmati senja di hamparan gurun pasir Desert Safari Dubai.',
            'is_wide' => false,
        ],
        'dubai/02-kebersamaan-lobi-hotel-dubai.jpg' => [
            'title' => 'Kebersamaan Peserta di Hotel Dubai',
            'slug' => 'kebersamaan-peserta-di-hotel-dubai',
            'location' => 'Dubai, Uni Emirat Arab',
            'alt' => 'Foto bersama peserta Renas Tour di lobi hotel Dubai',
            'description' => 'Suasana hangat dan keceriaan rombongan peserta Renas Tour sebelum memulai city tour dari lobi hotel di Dubai.',
            'is_wide' => false,
        ],
        'dubai/03-kunjungan-masjid-dubai.mp4' => [
            'title' => 'Sapaan Peserta di Masjid Ikonik Dubai',
            'slug' => 'sapaan-peserta-di-masjid-ikonik-dubai',
            'location' => 'Dubai, Uni Emirat Arab',
            'alt' => 'Video rombongan Renas Tour di depan masjid ikonik Dubai',
            'description' => 'Cuplikan video keceriaan rombongan peserta Renas Tour menyapa hangat di pelataran masjid megah Dubai.',
            'is_wide' => false,
        ],
        'dubai/04-dune-bashing-desert-safari-dubai.mp4' => [
            'title' => 'Aksi Dune Bashing Desert Safari Dubai',
            'slug' => 'aksi-dune-bashing-desert-safari-dubai',
            'location' => 'Dubai, Uni Emirat Arab',
            'alt' => 'Video aksi dune bashing 4x4 di Desert Safari Dubai',
            'description' => 'Keseruan pengalaman dune bashing melintasi bukit pasir keemasan dalam tur Desert Safari Dubai bersama Renas Tour.',
            'is_wide' => false,
        ],
        'japan/01-rombongan-pohon-sakura-jepang.jpg' => [
            'title' => 'Kebersamaan di Bawah Pohon Sakura Jepang',
            'slug' => 'kebersamaan-di-bawah-pohon-sakura-jepang',
            'location' => 'Jepang',
            'alt' => 'Rombongan peserta Renas Tour berfoto di bawah pohon sakura Jepang',
            'description' => 'Foto bersama rombongan peserta Renas Tour menikmati cerahnya langit musim semi di bawah pohon sakura yang bermekaran di Jepang.',
            'is_wide' => true,
        ],
        'japan/02-jamuan-makan-malam-ryokan-jepang.jpg' => [
            'title' => 'Jamuan Makan Malam Tradisional Ryokan Jepang',
            'slug' => 'jamuan-makan-malam-tradisional-ryokan-jepang',
            'location' => 'Jepang',
            'alt' => 'Peserta Renas Tour mengenakan yukata saat makan malam ryokan Jepang',
            'description' => 'Pengalaman hangat jamuan makan malam khas Jepang di ruang tatami sambil mengenakan yukata bersama rombongan Renas Tour.',
            'is_wide' => false,
        ],
        'japan/03-bunga-sakura-pink-musim-semi-jepang.jpg' => [
            'title' => 'Pesona Mekar Bunga Sakura Musim Semi',
            'slug' => 'pesona-mekar-bunga-sakura-musim-semi',
            'location' => 'Jepang',
            'alt' => 'Kelopak bunga sakura merah muda bermekaran di Jepang',
            'description' => 'Keindahan gugusan kelopak bunga sakura merah muda yang bermekaran indah selama perjalanan musim semi Renas Tour di Jepang.',
            'is_wide' => false,
        ],
        'japan/04-mekar-bunga-sakura-putih-jepang.jpg' => [
            'title' => 'Detail Bunga Sakura Putih Musim Semi',
            'slug' => 'detail-bunga-sakura-putih-musim-semi',
            'location' => 'Jepang',
            'alt' => 'Close-up bunga sakura putih merah muda di Jepang',
            'description' => 'Potret dekat kuncup dan kelopak sakura putih merah muda yang segar di taman wisata Jepang.',
            'is_wide' => false,
        ],
        'thailand/01-rombongan-wat-arun-bangkok.jpg' => [
            'title' => 'Kunjungan Rombongan ke Wat Arun Bangkok',
            'slug' => 'kunjungan-rombongan-ke-wat-arun-bangkok',
            'location' => 'Bangkok, Thailand',
            'alt' => 'Rombongan peserta Renas Tour di depan Wat Arun Bangkok Thailand',
            'description' => 'Momen foto bersama rombongan peserta Renas Tour dengan salam khas Thailand di depan kemegahan kuil Wat Arun, Bangkok.',
            'is_wide' => false,
        ],
        'thailand/02-sanctuary-of-truth-pattaya.jpg' => [
            'title' => 'Wisata Budaya Sanctuary of Truth Pattaya',
            'slug' => 'wisata-budaya-sanctuary-of-truth-pattaya',
            'location' => 'Pattaya, Thailand',
            'alt' => 'Peserta Renas Tour berfoto di depan Sanctuary of Truth Pattaya',
            'description' => 'Keceriaan rombongan peserta Renas Tour mengagumi arsitektur ukiran kayu megah Sanctuary of Truth di Pattaya, Thailand.',
            'is_wide' => false,
        ],
        'thailand/03-keberangkatan-peserta-bus-wisata-thailand.jpg' => [
            'title' => 'Antusiasme Peserta di Bus Wisata Thailand',
            'slug' => 'antusiasme-peserta-di-bus-wisata-thailand',
            'location' => 'Thailand',
            'alt' => 'Peserta Renas Tour antusias memegang paspor di bus wisata Thailand',
            'description' => 'Senyum ceria peserta Renas Tour menunjukkan paspor di dalam bus wisata saat memulai perjalanan seru menjelajahi Thailand.',
            'is_wide' => false,
        ],
        'tiongkok/01-heaven-gate-gunung-tianmen-zhangjiajie.jpg' => [
            'title' => 'Tangga Heaven Gate Gunung Tianmen Zhangjiajie',
            'slug' => 'tangga-heaven-gate-gunung-tianmen-zhangjiajie',
            'location' => 'Zhangjiajie, Tiongkok',
            'alt' => 'Rombongan Renas Tour di tangga Heaven Gate Gunung Tianmen Zhangjiajie',
            'description' => 'Foto bersama rombongan peserta Renas Tour di depan tangga ikonik menuju Heaven Gate Gunung Tianmen, Zhangjiajie.',
            'is_wide' => false,
        ],
        'tiongkok/02-kedatangan-rombongan-hong-kong.jpg' => [
            'title' => 'Kedatangan Rombongan Tour di Hong Kong',
            'slug' => 'kedatangan-rombongan-tour-di-hong-kong',
            'location' => 'Hong Kong, Tiongkok',
            'alt' => 'Rombongan peserta Renas Tour tiba di Bandara Hong Kong',
            'description' => 'Semangat dan kebersamaan peserta Renas Tour setibanya di Bandara Internasional Hong Kong menuju rangkaian destinasi Tiongkok.',
            'is_wide' => true,
        ],
        'tiongkok/03-menara-72-qilou-malam-zhangjiajie.jpg' => [
            'title' => 'Pesona Malam Menara 72 Qilou Zhangjiajie',
            'slug' => 'pesona-malam-menara-72-qilou-zhangjiajie',
            'location' => 'Zhangjiajie, Tiongkok',
            'alt' => 'Kemegahan cahaya malam Menara 72 Qilou Zhangjiajie Tiongkok',
            'description' => 'Panorama menawan Menara 72 Qilou yang bermandikan cahaya lampu merah keemasan saat senja di Zhangjiajie, Tiongkok.',
            'is_wide' => false,
        ],
        'tiongkok/04-paviliun-emas-chunxi-road-chengdu.jpg' => [
            'title' => 'Wisata Kota di Paviliun Emas Chengdu',
            'slug' => 'wisata-kota-di-paviliun-emas-chengdu',
            'location' => 'Chengdu, Tiongkok',
            'alt' => 'Rombongan peserta Renas Tour di depan paviliun emas Chengdu Tiongkok',
            'description' => 'Momen kebersamaan rombongan Renas Tour berfoto di depan arsitektur paviliun berornamen emas di kawasan perbelanjaan Chengdu.',
            'is_wide' => false,
        ],
        'tiongkok/05-sapaan-peserta-chunxi-road-chengdu.mp4' => [
            'title' => 'Video Keceriaan Peserta di Chengdu Tiongkok',
            'slug' => 'video-keceriaan-peserta-di-chengdu-tiongkok',
            'location' => 'Chengdu, Tiongkok',
            'alt' => 'Video sapaan ceria rombongan Renas Tour di Chengdu Tiongkok',
            'description' => 'Cuplikan video keseruan peserta Renas Tour melambaikan tangan penuh semangat di depan paviliun emas kota Chengdu, Tiongkok.',
            'is_wide' => false,
        ],
        'tiongkok/06-stasiun-kereta-chongqing-utara.jpg' => [
            'title' => 'Perjalanan Kereta Cepat di Stasiun Chongqing Utara',
            'slug' => 'perjalanan-kereta-cepat-di-stasiun-chongqing-utara',
            'location' => 'Chongqing, Tiongkok',
            'alt' => 'Rombongan Renas Tour di Stasiun Kereta Api Chongqing Utara',
            'description' => 'Rombongan peserta Renas Tour bersiap melanjutkan perjalanan antarkota dari Stasiun Kereta Api Chongqing Utara, Tiongkok.',
            'is_wide' => false,
        ],
        'tiongkok/07-kerajinan-anyaman-daun-palem-chengdu.jpg' => [
            'title' => 'Seni Anyaman Daun Palem Kota Tua Chengdu',
            'slug' => 'seni-anyaman-daun-palem-kota-tua-chengdu',
            'location' => 'Chengdu, Tiongkok',
            'alt' => 'Kios kerajinan tradisional anyaman daun palem di kota tua Chengdu',
            'description' => 'Keunikan kios seni kerajinan tangan anyaman daun palem tradisional yang ditemui peserta saat menyusuri kota tua Chengdu.',
            'is_wide' => false,
        ],
        'tiongkok/08-gerbang-kayu-kota-tua-chengdu.jpg' => [
            'title' => 'Arsitektur Klasik Kota Tua Chengdu',
            'slug' => 'arsitektur-klasik-kota-tua-chengdu',
            'location' => 'Chengdu, Tiongkok',
            'alt' => 'Gerbang kayu tradisional berukir klasik di kota tua Chengdu Tiongkok',
            'description' => 'Detail arsitektur bangunan kayu klasik dan kaligrafi tradisional di kawasan bersejarah kota tua Chengdu, Tiongkok.',
            'is_wide' => false,
        ],
        'tiongkok/09-puncak-berkabut-gunung-tianmen-zhangjiajie.jpg' => [
            'title' => 'Panorama Berkabut Pegunungan Tianmen Zhangjiajie',
            'slug' => 'panorama-berkabut-pegunungan-tianmen-zhangjiajie',
            'location' => 'Zhangjiajie, Tiongkok',
            'alt' => 'Rombongan Renas Tour berlatar puncak berkabut Gunung Tianmen Zhangjiajie',
            'description' => 'Foto bersama rombongan peserta Renas Tour dengan latar pemandangan pegunungan karst berkabut di Gunung Tianmen, Zhangjiajie.',
            'is_wide' => false,
        ],
        'tiongkok/10-patung-he-long-park-zhangjiajie.jpg' => [
            'title' => 'Monumen He Long Park Zhangjiajie',
            'slug' => 'monumen-he-long-park-zhangjiajie',
            'location' => 'Zhangjiajie, Tiongkok',
            'alt' => 'Patung monumen He Long Park di kawasan wisata Zhangjiajie Tiongkok',
            'description' => 'Suasana berkabut di depan patung monumen bersejarah He Long Park yang menjadi salah satu persinggahan wisata Zhangjiajie.',
            'is_wide' => false,
        ],
        'tiongkok/11-rombongan-menara-72-qilou-zhangjiajie.jpg' => [
            'title' => 'Kunjungan Rombongan di Menara 72 Qilou Zhangjiajie',
            'slug' => 'kunjungan-rombongan-di-menara-72-qilou-zhangjiajie',
            'location' => 'Zhangjiajie, Tiongkok',
            'alt' => 'Rombongan peserta Renas Tour di pelataran Menara 72 Qilou Zhangjiajie',
            'description' => 'Antusiasme peserta Renas Tour mengabadikan momen kebersamaan di pelataran Menara 72 Qilou Zhangjiajie di tengah gerimis.',
            'is_wide' => false,
        ],
        'tiongkok/12-kebersamaan-pelataran-72-qilou-zhangjiajie.jpg' => [
            'title' => 'Momen Ceria Pelataran 72 Qilou Zhangjiajie',
            'slug' => 'momen-ceria-pelataran-72-qilou-zhangjiajie',
            'location' => 'Zhangjiajie, Tiongkok',
            'alt' => 'Kebersamaan rombongan Renas Tour berpayung di Menara 72 Qilou Zhangjiajie',
            'description' => 'Senyum hangat seluruh rombongan peserta Renas Tour berfoto bersama berlatar Menara 72 Qilou dan perbukitan berkabut Zhangjiajie.',
            'is_wide' => false,
        ],
    ];

    public function __construct(
        private readonly SeoService $seoService,
        private readonly GalleryCategoryService $galleryCategoryService,
    ) {}

    /**
     * Create a new gallery item inside a database transaction with automatic SEO.
     *
     * @param  array<string, mixed>  $validatedData
     */
    public function create(array $validatedData): Gallery
    {
        $normalizedData = $this->normalizeAttributes($validatedData);

        return DB::transaction(function () use ($normalizedData): Gallery {
            $gallery = Gallery::query()->create($normalizedData);
            $gallery->load(['category', 'media']);

            $this->seoService->syncAutomaticForGallery($gallery);

            return $gallery->refresh();
        });
    }

    /**
     * Update an existing gallery item inside a database transaction and refresh automatic SEO.
     *
     * @param  array<string, mixed>  $validatedData
     */
    public function update(Gallery $gallery, array $validatedData): Gallery
    {
        $previousCategoryId = $gallery->category_id;
        $normalizedData = $this->normalizeAttributes($validatedData, $gallery);

        return DB::transaction(function () use ($gallery, $normalizedData, $previousCategoryId): Gallery {
            $gallery->fill($normalizedData);
            $gallery->save();

            $gallery->load(['category', 'media']);
            $this->seoService->syncAutomaticForGallery($gallery);
            $this->refreshCategorySeoWhenFallbackNeeded($gallery->category);

            if ($previousCategoryId !== null && $previousCategoryId !== $gallery->category_id) {
                $previousCategory = GalleryCategory::query()->with('media')->find($previousCategoryId);
                $this->refreshCategorySeoWhenFallbackNeeded($previousCategory);
            }

            return $gallery->refresh();
        });
    }

    /**
     * Activate or deactivate a gallery item inside a database transaction.
     */
    public function setActiveStatus(Gallery $gallery, bool $isActive): Gallery
    {
        return DB::transaction(function () use ($gallery, $isActive): Gallery {
            $gallery->is_active = $isActive;
            $gallery->save();

            $gallery->load('category.media');
            $this->refreshCategorySeoWhenFallbackNeeded($gallery->category);

            return $gallery->refresh();
        });
    }

    /**
     * Synchronize Spatie media metadata (name & alt) and refresh automatic SEO for the gallery and fallback category.
     */
    public function syncMediaMetadataAndSeo(Gallery $gallery): void
    {
        $gallery->unsetRelation('media');

        if ($gallery->isImage() && $gallery->getVideoMedia() !== null) {
            $gallery->clearMediaCollection(Gallery::VIDEO_MEDIA_COLLECTION);
            $gallery->unsetRelation('media');
        }

        $gallery->load(['category.media', 'media']);

        $this->seoService->syncAutomaticForGallery($gallery);
        $this->refreshCategorySeoWhenFallbackNeeded($gallery->category);
    }

    /**
     * Delete a gallery item inside a database transaction.
     */
    public function delete(Gallery $gallery): bool
    {
        $categoryId = $gallery->category_id;

        return DB::transaction(function () use ($gallery, $categoryId): bool {
            $deleted = (bool) $gallery->delete();

            if ($deleted && $categoryId !== null) {
                $category = GalleryCategory::query()->with('media')->find($categoryId);
                $this->refreshCategorySeoWhenFallbackNeeded($category);
            }

            return $deleted;
        });
    }

    /**
     * Permanently delete all gallery items, gallery categories, their Spatie media files, and their SEO records.
     */
    public function purgeAll(): void
    {
        Gallery::query()
            ->with(['media', 'seo'])
            ->orderBy('id')
            ->each(static function (Gallery $gallery): void {
                $gallery->delete();
            });

        GalleryCategory::query()
            ->with(['media', 'seo'])
            ->orderBy('id')
            ->each(static function (GalleryCategory $galleryCategory): void {
                $galleryCategory->delete();
            });

        Media::query()
            ->whereIn('model_type', [Gallery::class, GalleryCategory::class])
            ->orderBy('id')
            ->each(static function (Media $media): void {
                $media->delete();
            });

        $orphanedSeoImages = DB::table('seo')
            ->whereIn('model_type', [Gallery::class, GalleryCategory::class])
            ->pluck('image')
            ->filter(static fn (mixed $path): bool => is_string($path) && trim($path) !== '')
            ->values()
            ->all();

        DB::table('seo')
            ->whereIn('model_type', [Gallery::class, GalleryCategory::class])
            ->delete();

        foreach ($orphanedSeoImages as $imagePath) {
            $this->seoService->deleteOrphanedImageIfUnused($imagePath);
        }
    }

    /**
     * Seed gallery items from categorized folders idempotently without overwriting manual edits.
     */
    public function seedDefaultGalleries(?string $sourceDirectory = null): void
    {
        $discoveredCategories = $this->galleryCategoryService->discoverCategoryDirectories($sourceDirectory);

        if ($discoveredCategories === []) {
            return;
        }

        $requiredCategorySlugs = array_column($discoveredCategories, 'slug');
        $categoriesBySlug = GalleryCategory::query()
            ->with('media')
            ->whereIn('slug', $requiredCategorySlugs)
            ->get()
            ->keyBy('slug');

        if ($categoriesBySlug->count() < count($requiredCategorySlugs)) {
            $this->galleryCategoryService->seedDefaultCategories($sourceDirectory);

            $categoriesBySlug = GalleryCategory::query()
                ->with('media')
                ->whereIn('slug', $requiredCategorySlugs)
                ->get()
                ->keyBy('slug');
        }

        $sequence = 1;
        $usedSlugs = [];

        foreach ($discoveredCategories as $categoryData) {
            /** @var ?GalleryCategory $category */
            $category = $categoriesBySlug->get($categoryData['slug']);

            if ($category === null) {
                continue;
            }

            $categoryItemNumber = 1;

            foreach ($categoryData['media_files'] as $mediaPath) {
                $mediaType = $this->detectMediaType($mediaPath);
                $itemData = $this->resolveGalleryItemMetadata(
                    categoryName: $category->name,
                    categorySlug: $category->slug,
                    mediaPath: $mediaPath,
                    mediaType: $mediaType,
                    categoryItemNumber: $categoryItemNumber,
                    usedSlugs: $usedSlugs,
                );
                $usedSlugs[$itemData['slug']] = true;

                DB::transaction(function () use ($category, $mediaPath, $mediaType, $itemData, $sequence): void {
                    $existingGallery = Gallery::query()
                        ->with(['media', 'seo'])
                        ->where('slug', $itemData['slug'])
                        ->first();

                    $gallery = $existingGallery ?? Gallery::query()->create([
                        'category_id' => $category->id,
                        'media_type' => $mediaType,
                        'title' => $itemData['title'],
                        'slug' => $itemData['slug'],
                        'location' => $itemData['location'],
                        'alt' => $itemData['alt'],
                        'description' => $itemData['description'],
                        'sequence' => $sequence,
                        'is_wide' => $itemData['is_wide'],
                        'is_active' => true,
                    ]);

                    if ($existingGallery === null && File::exists($mediaPath)) {
                        $altText = $gallery->getImageAlt();
                        $sanitizedFileName = $this->galleryCategoryService->buildSafeMediaFileName(
                            basename($mediaPath),
                            $gallery->slug ?? $itemData['slug'],
                        );

                        if ($mediaType === GalleryMediaType::Video && $gallery->getVideoMedia() === null) {
                            $gallery
                                ->addMedia($mediaPath)
                                ->preservingOriginal()
                                ->usingName($altText)
                                ->usingFileName($sanitizedFileName)
                                ->withCustomProperties(['alt' => $altText])
                                ->toMediaCollection(Gallery::VIDEO_MEDIA_COLLECTION, 'public');
                        } elseif ($mediaType === GalleryMediaType::Image && $gallery->getImageMedia() === null) {
                            $gallery
                                ->addMedia($mediaPath)
                                ->preservingOriginal()
                                ->usingName($altText)
                                ->usingFileName($sanitizedFileName)
                                ->withCustomProperties(['alt' => $altText])
                                ->toMediaCollection(Gallery::MEDIA_COLLECTION, 'public');
                        }
                    }

                    if ($gallery->seo()->doesntExist()) {
                        $gallery->load(['category.media', 'media']);
                        $this->seoService->syncAutomaticForGallery($gallery);
                    }

                    $this->refreshCategorySeoWhenFallbackNeeded($category);
                });

                $sequence++;
                $categoryItemNumber++;
            }
        }
    }

    private function detectMediaType(string $mediaPath): GalleryMediaType
    {
        $extension = strtolower((string) pathinfo($mediaPath, PATHINFO_EXTENSION));

        if (in_array($extension, GalleryCategoryService::VIDEO_EXTENSIONS, true)) {
            return GalleryMediaType::Video;
        }

        return GalleryMediaType::Image;
    }

    /**
     * @param  array<string, true>  $usedSlugs
     * @return array{
     *     title: string,
     *     slug: string,
     *     location: string,
     *     alt: string,
     *     description: string,
     *     is_wide: bool
     * }
     */
    private function resolveGalleryItemMetadata(
        string $categoryName,
        string $categorySlug,
        string $mediaPath,
        GalleryMediaType $mediaType,
        int $categoryItemNumber,
        array $usedSlugs = [],
    ): array {
        $fileName = basename($mediaPath);
        $metadataKey = "{$categorySlug}/{$fileName}";
        $curated = self::ITEM_METADATA[$metadataKey] ?? null;

        if ($curated !== null) {
            return [
                'title' => $curated['title'],
                'slug' => $curated['slug'],
                'location' => $curated['location'],
                'alt' => Str::limit($curated['alt'], 160, ''),
                'description' => $curated['description'],
                'is_wide' => $curated['is_wide'],
            ];
        }

        $mediaLabel = $mediaType === GalleryMediaType::Video ? 'Video' : 'Foto';
        $rawBaseName = (string) pathinfo($fileName, PATHINFO_FILENAME);
        $cleanedBaseName = trim((string) preg_replace('/^\d+[-_\s]*/', '', $rawBaseName));
        $isOpaqueDownloadName = str_starts_with(strtolower($rawBaseName), 'saveclip')
            || $cleanedBaseName === ''
            || strlen($cleanedBaseName) > 60;

        $title = $isOpaqueDownloadName
            ? "Momen {$mediaLabel} {$categoryName} #{$categoryItemNumber}"
            : Str::title(str_replace(['-', '_'], ' ', $cleanedBaseName));

        $slug = $isOpaqueDownloadName
            ? Str::slug("{$categorySlug}-{$mediaLabel}-{$categoryItemNumber}")
            : Str::slug("{$categorySlug}-{$cleanedBaseName}");

        if ($slug === '') {
            $slug = Str::slug("{$categorySlug}-{$categoryItemNumber}");
        }

        if (isset($usedSlugs[$slug])) {
            $slug = Str::slug("{$slug}-{$mediaLabel}-{$categoryItemNumber}");
        }

        $alt = Str::limit("{$mediaLabel} perjalanan {$categoryName} — {$title}", 160, '');
        $description = Str::limit(
            "Dokumentasi {$mediaLabel} perjalanan {$title} di {$categoryName} bersama Renas Tour.",
            160,
        );

        return [
            'title' => $title,
            'slug' => $slug,
            'location' => $categoryName,
            'alt' => $alt,
            'description' => $description,
            'is_wide' => false,
        ];
    }

    private function refreshCategorySeoWhenFallbackNeeded(?GalleryCategory $galleryCategory): void
    {
        if ($galleryCategory === null) {
            return;
        }

        if ($galleryCategory->getCoverImageMedia() !== null) {
            return;
        }

        $this->seoService->syncAutomaticForGalleryCategory($galleryCategory);
    }

    /**
     * @param  array<string, mixed>  $rawData
     * @return array<string, mixed>
     */
    private function normalizeAttributes(array $rawData, ?Gallery $existingGallery = null): array
    {
        $title = trim((string) ($rawData['title'] ?? $existingGallery?->title ?? ''));
        $rawAlt = $this->normalizeNullableString($rawData['alt'] ?? $existingGallery?->alt ?? null);
        $sequenceValue = $rawData['sequence'] ?? $existingGallery?->sequence ?? 0;
        $rawMediaType = $rawData['media_type'] ?? $existingGallery?->media_type ?? GalleryMediaType::Image;
        $mediaType = $rawMediaType instanceof GalleryMediaType
            ? $rawMediaType
            : (GalleryMediaType::tryFrom((string) $rawMediaType) ?? GalleryMediaType::Image);

        $normalizedData = [
            'category_id' => (int) ($rawData['category_id'] ?? $existingGallery?->category_id),
            'media_type' => $mediaType,
            'title' => $title,
            'alt' => $rawAlt ?? $title,
            'description' => $this->normalizeNullableString($rawData['description'] ?? null),
            'sequence' => is_numeric($sequenceValue) ? max(0, (int) $sequenceValue) : 0,
            'is_wide' => (bool) ($rawData['is_wide'] ?? $existingGallery?->is_wide ?? false),
            'is_active' => (bool) ($rawData['is_active'] ?? $existingGallery?->is_active ?? true),
        ];

        $slug = is_string($rawData['slug'] ?? null) ? trim($rawData['slug']) : '';

        if ($slug !== '') {
            $normalizedData['slug'] = $slug;
        }

        return $normalizedData;
    }

    private function normalizeNullableString(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmedValue = trim($value);

        return $trimmedValue === '' ? null : $trimmedValue;
    }
}
