<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\GalleryCategory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class GalleryCategoryService
{
    /**
     * Default gallery categories sourced from the static visitor gallery page.
     *
     * @var list<array{
     *     name: string,
     *     slug: string,
     *     sequence: int,
     *     description: string,
     *     asset_path: string,
     *     image_alt: string
     * }>
     */
    public const array DEFAULT_CATEGORIES = [
        [
            'name' => 'Singapore',
            'slug' => 'singapore',
            'sequence' => 1,
            'description' => 'Dokumentasi destinasi ikonik dan pengalaman perjalanan peserta Renas Tour di Singapura.',
            'asset_path' => 'assets/images/singapore-hero.jpg',
            'image_alt' => 'Gallery Perjalanan Singapore Renas Tour',
        ],
        [
            'name' => 'Thailand',
            'slug' => 'thailand',
            'sequence' => 2,
            'description' => 'Dokumentasi pesona budaya Bangkok, kuil bersejarah, dan pulau tropis Thailand bersama Renas Tour.',
            'asset_path' => 'assets/images/thailand-hero.jpg',
            'image_alt' => 'Gallery Perjalanan Thailand Renas Tour',
        ],
        [
            'name' => 'Vietnam',
            'slug' => 'vietnam',
            'sequence' => 3,
            'description' => 'Dokumentasi pelayaran Ha Long Bay, lampion kota tua Hoi An, dan Golden Bridge Da Nang di Vietnam.',
            'asset_path' => 'assets/images/vietnam-hero.jpg',
            'image_alt' => 'Gallery Perjalanan Vietnam Renas Tour',
        ],
        [
            'name' => 'Momen Peserta',
            'slug' => 'momen-peserta',
            'sequence' => 4,
            'description' => 'Momen kebersamaan dan keceriaan peserta perjalanan wisata Renas Tour di berbagai destinasi Asia.',
            'asset_path' => 'assets/images/travelers-group.jpg',
            'image_alt' => 'Momen Kebersamaan Peserta Renas Tour',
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
     * Seed default gallery categories from the static gallery page idempotently without overwriting edits.
     */
    public function seedDefaultCategories(): void
    {
        foreach (self::DEFAULT_CATEGORIES as $categoryData) {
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

                if ($existingCategory === null && $galleryCategory->getCoverImageMedia() === null) {
                    $sourcePath = public_path($categoryData['asset_path']);

                    if (File::exists($sourcePath)) {
                        $altText = $galleryCategory->getSeoImageAlt();

                        $galleryCategory
                            ->addMedia($sourcePath)
                            ->preservingOriginal()
                            ->usingName($altText)
                            ->usingFileName(basename($categoryData['asset_path']))
                            ->withCustomProperties(['alt' => $altText])
                            ->toMediaCollection(GalleryCategory::COVER_IMAGE_MEDIA_COLLECTION, 'public');
                    }
                }

                if ($galleryCategory->seo()->doesntExist()) {
                    $this->seoService->syncAutomaticForGalleryCategory($galleryCategory);
                }
            });
        }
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
