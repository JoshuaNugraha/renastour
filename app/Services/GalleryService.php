<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\GalleryMediaType;
use App\Models\Gallery;
use App\Models\GalleryCategory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class GalleryService
{
    /**
     * Default gallery items sourced from the static visitor gallery page.
     *
     * @var list<array{
     *     category_slug: string,
     *     title: string,
     *     slug: string,
     *     location: string,
     *     alt: string,
     *     description: string,
     *     asset_path: string,
     *     sequence: int,
     *     is_wide: bool
     * }>
     */
    public const array DEFAULT_GALLERIES = [
        [
            'category_slug' => 'singapore',
            'title' => 'Senja di Marina Bay Sands',
            'slug' => 'senja-di-marina-bay-sands',
            'location' => 'Singapura',
            'alt' => 'Senja Marina Bay Sands',
            'description' => 'Suasana senja yang memukau di kawasan Marina Bay Sands, Singapura bersama peserta Renas Tour.',
            'asset_path' => 'assets/images/singapore-hero.jpg',
            'sequence' => 1,
            'is_wide' => true,
        ],
        [
            'category_slug' => 'singapore',
            'title' => 'Jewel Changi Rain Vortex',
            'slug' => 'jewel-changi-rain-vortex',
            'location' => 'Singapura',
            'alt' => 'Jewel Changi Rain Vortex',
            'description' => 'Keindahan air terjun indoor Rain Vortex di Jewel Changi Airport, Singapura.',
            'asset_path' => 'assets/images/singapore-jewel.jpg',
            'sequence' => 2,
            'is_wide' => false,
        ],
        [
            'category_slug' => 'thailand',
            'title' => 'Matahari Terbenam Wat Arun',
            'slug' => 'matahari-terbenam-wat-arun',
            'location' => 'Bangkok, Thailand',
            'alt' => 'Wat Arun Bangkok',
            'description' => 'Panorama matahari terbenam di kuil ikonik Wat Arun tepi Sungai Chao Phraya, Bangkok, Thailand.',
            'asset_path' => 'assets/images/thailand-hero.jpg',
            'sequence' => 3,
            'is_wide' => false,
        ],
        [
            'category_slug' => 'momen-peserta',
            'title' => 'Kebersamaan Peserta Tour',
            'slug' => 'kebersamaan-peserta-tour',
            'location' => 'Momen Peserta',
            'alt' => 'Rombongan Renas Tour',
            'description' => 'Keceriaan dan momen kebersamaan rombongan peserta perjalanan wisata Renas Tour.',
            'asset_path' => 'assets/images/travelers-group.jpg',
            'sequence' => 4,
            'is_wide' => false,
        ],
        [
            'category_slug' => 'thailand',
            'title' => 'Laguna Toska Phi Phi',
            'slug' => 'laguna-toska-phi-phi',
            'location' => 'Phuket, Thailand',
            'alt' => 'Phi Phi Island',
            'description' => 'Jernihnya perairan laguna berwarna toska di Phi Phi Island, Phuket, Thailand.',
            'asset_path' => 'assets/images/thailand-island.jpg',
            'sequence' => 5,
            'is_wide' => false,
        ],
        [
            'category_slug' => 'vietnam',
            'title' => 'Pagi Berkabut Ha Long Bay',
            'slug' => 'pagi-berkabut-ha-long-bay',
            'location' => 'Ha Long, Vietnam',
            'alt' => 'Ha Long Bay',
            'description' => 'Pemandangan pagi berkabut di antara gugusan tebing kapur zamrud Ha Long Bay, Vietnam.',
            'asset_path' => 'assets/images/vietnam-hero.jpg',
            'sequence' => 6,
            'is_wide' => true,
        ],
        [
            'category_slug' => 'vietnam',
            'title' => 'Malam Lampion Hoi An',
            'slug' => 'malam-lampion-hoi-an',
            'location' => 'Hoi An, Vietnam',
            'alt' => 'Lampion Hoi An',
            'description' => 'Suasana malam penuh warna lampion tradisional di kota tua Hoi An, Vietnam.',
            'asset_path' => 'assets/images/vietnam-hoian.jpg',
            'sequence' => 7,
            'is_wide' => false,
        ],
        [
            'category_slug' => 'vietnam',
            'title' => 'Golden Bridge Ba Na Hills',
            'slug' => 'golden-bridge-ba-na-hills',
            'location' => 'Da Nang, Vietnam',
            'alt' => 'Golden Bridge Da Nang',
            'description' => 'Ikon jembatan tangan raksasa Golden Bridge di perbukitan Ba Na Hills, Da Nang, Vietnam.',
            'asset_path' => 'assets/images/vietnam-danang.jpg',
            'sequence' => 8,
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
     * Seed default gallery items from the static gallery page idempotently without overwriting edits.
     */
    public function seedDefaultGalleries(): void
    {
        $requiredCategorySlugs = array_values(array_unique(array_column(self::DEFAULT_GALLERIES, 'category_slug')));
        $categoriesBySlug = GalleryCategory::query()
            ->whereIn('slug', $requiredCategorySlugs)
            ->get()
            ->keyBy('slug');

        if ($categoriesBySlug->count() < count($requiredCategorySlugs)) {
            $this->galleryCategoryService->seedDefaultCategories();

            $categoriesBySlug = GalleryCategory::query()
                ->whereIn('slug', $requiredCategorySlugs)
                ->get()
                ->keyBy('slug');
        }

        foreach (self::DEFAULT_GALLERIES as $galleryData) {
            /** @var ?GalleryCategory $category */
            $category = $categoriesBySlug->get($galleryData['category_slug']);

            if ($category === null) {
                continue;
            }

            DB::transaction(function () use ($category, $galleryData): void {
                $existingGallery = Gallery::query()
                    ->with(['media', 'seo'])
                    ->where('slug', $galleryData['slug'])
                    ->first();

                $gallery = $existingGallery ?? Gallery::query()->create([
                    'category_id' => $category->id,
                    'title' => $galleryData['title'],
                    'slug' => $galleryData['slug'],
                    'location' => $galleryData['location'],
                    'alt' => $galleryData['alt'],
                    'description' => $galleryData['description'],
                    'sequence' => $galleryData['sequence'],
                    'is_wide' => $galleryData['is_wide'],
                    'is_active' => true,
                ]);

                if ($existingGallery === null && $gallery->getImageMedia() === null) {
                    $sourcePath = public_path($galleryData['asset_path']);

                    if (File::exists($sourcePath)) {
                        $altText = $gallery->getImageAlt();

                        $gallery
                            ->addMedia($sourcePath)
                            ->preservingOriginal()
                            ->usingName($altText)
                            ->usingFileName(basename($galleryData['asset_path']))
                            ->withCustomProperties(['alt' => $altText])
                            ->toMediaCollection(Gallery::MEDIA_COLLECTION, 'public');
                    }
                }

                if ($gallery->seo()->doesntExist()) {
                    $gallery->load(['category', 'media']);
                    $this->seoService->syncAutomaticForGallery($gallery);
                }
            });
        }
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
