<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\GalleryCategory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class GalleryCategoryService
{
    public const string DEFAULT_SOURCE_DIRECTORY = 'assets/gallery';

    /**
     * Supported image extensions matching Gallery and GalleryCategory media collections.
     *
     * @var list<string>
     */
    public const array IMAGE_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp'];

    /**
     * Supported video extensions matching Gallery video media collection.
     *
     * @var list<string>
     */
    public const array VIDEO_EXTENSIONS = ['mp4', 'webm', 'mov'];

    /**
     * Curated SEO metadata and preferred cover images keyed by category folder slug.
     *
     * @var array<string, array{
     *     sequence: int,
     *     description: string,
     *     image_alt: string,
     *     cover_file: string
     * }>
     */
    public const array CATEGORY_METADATA = [
        'dubai' => [
            'sequence' => 1,
            'description' => 'Dokumentasi petualangan Desert Safari, masjid ikonik, dan kebersamaan peserta Renas Tour di Dubai.',
            'image_alt' => 'Gallery Perjalanan Dubai Renas Tour',
            'cover_file' => '01-desert-safari-dubai.jpg',
        ],
        'japan' => [
            'sequence' => 2,
            'description' => 'Dokumentasi mekarnya bunga sakura musim semi dan pengalaman budaya tradisional Jepang bersama Renas Tour.',
            'image_alt' => 'Gallery Perjalanan Japan Renas Tour',
            'cover_file' => '01-rombongan-pohon-sakura-jepang.jpg',
        ],
        'thailand' => [
            'sequence' => 3,
            'description' => 'Dokumentasi pesona budaya Wat Arun Bangkok, Sanctuary of Truth Pattaya, dan keseruan peserta Renas Tour di Thailand.',
            'image_alt' => 'Gallery Perjalanan Thailand Renas Tour',
            'cover_file' => '01-rombongan-wat-arun-bangkok.jpg',
        ],
        'tiongkok' => [
            'sequence' => 4,
            'description' => 'Dokumentasi keindahan Gunung Tianmen Zhangjiajie, Menara 72 Qilou, Chengdu, Chongqing, dan Hong Kong bersama Renas Tour.',
            'image_alt' => 'Gallery Perjalanan Tiongkok Renas Tour',
            'cover_file' => '01-heaven-gate-gunung-tianmen-zhangjiajie.jpg',
        ],
    ];

    public function __construct(
        private readonly SeoService $seoService,
    ) {}

    /**
     * Create a new gallery category inside a database transaction with automatic SEO.
     *
     * @param  array<string, mixed>  $validatedData
     */
    public function create(array $validatedData): GalleryCategory
    {
        $normalizedData = $this->normalizeAttributes($validatedData);

        return DB::transaction(function () use ($normalizedData): GalleryCategory {
            $galleryCategory = GalleryCategory::query()->create($normalizedData);
            $this->seoService->syncAutomaticForGalleryCategory($galleryCategory);

            return $galleryCategory->refresh();
        });
    }

    /**
     * Update an existing gallery category inside a database transaction and refresh automatic SEO.
     *
     * @param  array<string, mixed>  $validatedData
     */
    public function update(GalleryCategory $galleryCategory, array $validatedData): GalleryCategory
    {
        $normalizedData = $this->normalizeAttributes($validatedData, $galleryCategory);

        return DB::transaction(function () use ($galleryCategory, $normalizedData): GalleryCategory {
            $galleryCategory->fill($normalizedData);
            $galleryCategory->save();

            $this->seoService->syncAutomaticForGalleryCategory($galleryCategory);

            return $galleryCategory->refresh();
        });
    }

    /**
     * Synchronize cover media metadata (name & alt) and refresh automatic SEO.
     */
    public function syncMediaMetadataAndSeo(GalleryCategory $galleryCategory): void
    {
        $this->seoService->syncAutomaticForGalleryCategory($galleryCategory);
    }

    /**
     * Delete a gallery category only when it has no associated gallery records.
     */
    public function delete(GalleryCategory $galleryCategory): bool
    {
        return DB::transaction(static function () use ($galleryCategory): bool {
            if (! $galleryCategory->canBeDeleted(fresh: true)) {
                return false;
            }

            return (bool) $galleryCategory->delete();
        });
    }

    /**
     * Discover non-empty category folders from a source directory where each folder name is the category name.
     *
     * @return list<array{
     *     name: string,
     *     slug: string,
     *     sequence: int,
     *     description: string,
     *     image_alt: string,
     *     directory_path: string,
     *     cover_image_path: ?string,
     *     media_files: list<string>
     * }>
     */
    public function discoverCategoryDirectories(?string $sourceDirectory = null): array
    {
        $resolvedDirectory = $sourceDirectory !== null && trim($sourceDirectory) !== ''
            ? trim($sourceDirectory)
            : public_path(self::DEFAULT_SOURCE_DIRECTORY);

        if (! File::isDirectory($resolvedDirectory)) {
            return [];
        }

        $subdirectories = File::directories($resolvedDirectory);
        usort(
            $subdirectories,
            static fn (string $firstPath, string $secondPath): int => strnatcasecmp(basename($firstPath), basename($secondPath)),
        );

        $discovered = [];

        foreach ($subdirectories as $directoryPath) {
            $categoryName = trim(basename($directoryPath));
            $categorySlug = Str::slug($categoryName);

            if ($categoryName === '' || $categorySlug === '') {
                continue;
            }

            $mediaFiles = $this->listSupportedMediaFiles($directoryPath);

            if ($mediaFiles === []) {
                continue;
            }

            $metadata = self::CATEGORY_METADATA[$categorySlug] ?? null;
            $coverImagePath = $this->resolveCoverImagePath($directoryPath, $mediaFiles, $metadata['cover_file'] ?? null);

            $discovered[] = [
                'name' => $categoryName,
                'slug' => $categorySlug,
                'sort_order' => $metadata['sequence'] ?? PHP_INT_MAX,
                'description' => $metadata['description']
                    ?? "Dokumentasi foto dan video perjalanan kategori {$categoryName} bersama Renas Tour.",
                'image_alt' => Str::limit(
                    $metadata['image_alt'] ?? "Gallery Perjalanan {$categoryName} Renas Tour",
                    160,
                    '',
                ),
                'directory_path' => $directoryPath,
                'cover_image_path' => $coverImagePath,
                'media_files' => $mediaFiles,
            ];
        }

        usort(
            $discovered,
            static function (array $firstItem, array $secondItem): int {
                $orderComparison = $firstItem['sort_order'] <=> $secondItem['sort_order'];

                if ($orderComparison !== 0) {
                    return $orderComparison;
                }

                return strnatcasecmp($firstItem['name'], $secondItem['name']);
            },
        );

        $categories = [];
        $sequence = 1;

        foreach ($discovered as $categoryData) {
            $categories[] = [
                'name' => $categoryData['name'],
                'slug' => $categoryData['slug'],
                'sequence' => $sequence,
                'description' => $categoryData['description'],
                'image_alt' => $categoryData['image_alt'],
                'directory_path' => $categoryData['directory_path'],
                'cover_image_path' => $categoryData['cover_image_path'],
                'media_files' => $categoryData['media_files'],
            ];
            $sequence++;
        }

        return $categories;
    }

    /**
     * Seed gallery categories from categorized folders idempotently without overwriting manual edits.
     */
    public function seedDefaultCategories(?string $sourceDirectory = null): void
    {
        $discoveredCategories = $this->discoverCategoryDirectories($sourceDirectory);

        foreach ($discoveredCategories as $categoryData) {
            DB::transaction(function () use ($categoryData): void {
                $existingCategory = GalleryCategory::query()
                    ->with(['media', 'seo'])
                    ->where('slug', $categoryData['slug'])
                    ->first();

                $galleryCategory = $existingCategory ?? GalleryCategory::query()->create([
                    'name' => $categoryData['name'],
                    'slug' => $categoryData['slug'],
                    'description' => $categoryData['description'],
                    'image_alt' => $categoryData['image_alt'],
                    'sequence' => $categoryData['sequence'],
                ]);

                $coverImagePath = $categoryData['cover_image_path'];

                if (
                    $existingCategory === null
                    && $galleryCategory->getCoverImageMedia() === null
                    && $coverImagePath !== null
                    && File::exists($coverImagePath)
                ) {
                    $altText = $galleryCategory->getSeoImageAlt();
                    $sanitizedFileName = $this->buildSafeMediaFileName(basename($coverImagePath), $galleryCategory->slug);

                    $galleryCategory
                        ->addMedia($coverImagePath)
                        ->preservingOriginal()
                        ->usingName($altText)
                        ->usingFileName($sanitizedFileName)
                        ->withCustomProperties(['alt' => $altText])
                        ->toMediaCollection(GalleryCategory::COVER_IMAGE_MEDIA_COLLECTION, 'public');
                }

                if ($galleryCategory->seo()->doesntExist()) {
                    $this->seoService->syncAutomaticForGalleryCategory($galleryCategory);
                }
            });
        }
    }

    /**
     * Build a clean SEO-friendly filename for Spatie MediaLibrary storage.
     */
    public function buildSafeMediaFileName(string $originalFileName, string $fallbackBaseName): string
    {
        $extension = strtolower((string) pathinfo($originalFileName, PATHINFO_EXTENSION));
        $baseName = Str::slug((string) pathinfo($originalFileName, PATHINFO_FILENAME));

        if ($baseName === '') {
            $baseName = Str::slug($fallbackBaseName);
        }

        if ($baseName === '') {
            $baseName = 'gallery-media';
        }

        $truncatedBaseName = Str::limit($baseName, 100, '');

        return $extension !== '' ? "{$truncatedBaseName}.{$extension}" : $truncatedBaseName;
    }

    /**
     * @return list<string>
     */
    private function listSupportedMediaFiles(string $directoryPath): array
    {
        $supportedExtensions = array_merge(self::IMAGE_EXTENSIONS, self::VIDEO_EXTENSIONS);
        $mediaFiles = [];

        foreach (File::files($directoryPath) as $fileInfo) {
            $extension = strtolower($fileInfo->getExtension());

            if (in_array($extension, $supportedExtensions, true)) {
                $mediaFiles[] = $fileInfo->getPathname();
            }
        }

        usort(
            $mediaFiles,
            static fn (string $firstPath, string $secondPath): int => strnatcasecmp(basename($firstPath), basename($secondPath)),
        );

        return $mediaFiles;
    }

    /**
     * @param  list<string>  $mediaFiles
     */
    private function resolveCoverImagePath(string $directoryPath, array $mediaFiles, ?string $preferredCoverFile): ?string
    {
        if ($preferredCoverFile !== null && $preferredCoverFile !== '') {
            $preferredPath = $directoryPath.DIRECTORY_SEPARATOR.$preferredCoverFile;

            if (File::exists($preferredPath)) {
                return $preferredPath;
            }
        }

        foreach ($mediaFiles as $mediaPath) {
            $extension = strtolower((string) pathinfo($mediaPath, PATHINFO_EXTENSION));

            if (in_array($extension, self::IMAGE_EXTENSIONS, true)) {
                return $mediaPath;
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $rawData
     * @return array{name: string, slug?: string, description: ?string, image_alt: ?string, sequence: int}
     */
    private function normalizeAttributes(array $rawData, ?GalleryCategory $existingCategory = null): array
    {
        $name = trim((string) ($rawData['name'] ?? $existingCategory?->name ?? ''));
        $description = $this->normalizeNullableString($rawData['description'] ?? null);
        $imageAlt = $this->normalizeNullableString($rawData['image_alt'] ?? null);

        $sequenceValue = $rawData['sequence'] ?? $existingCategory?->sequence ?? 0;
        $sequence = is_numeric($sequenceValue) ? max(0, (int) $sequenceValue) : 0;

        $normalizedData = [
            'name' => $name,
            'description' => $description,
            'image_alt' => $imageAlt,
            'sequence' => $sequence,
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
