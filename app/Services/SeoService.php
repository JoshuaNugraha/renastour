<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\SeoRobots;
use App\Models\Gallery;
use App\Models\GalleryCategory;
use App\Models\HomeHero;
use App\Models\Tour;
use App\Models\TourCategory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SeoService
{
    public const string IMAGE_STORAGE_DIRECTORY = 'seo-images';

    public const string DEFAULT_AUTHOR = 'Renas Tour';

    /**
     * @var array<string, string>
     */
    private const array TOUR_SLUG_PRIMARY_ASSETS = [
        'singapore-iconic-discovery-4h3m' => 'assets/images/singapore-hero.jpg',
        'bangkok-pattaya-golden-heritage-5h4m' => 'assets/images/thailand-hero.jpg',
        'hanoi-ha-long-bay-cruise-5h4m' => 'assets/images/vietnam-hero.jpg',
        'da-nang-golden-bridge-hoi-an-4h3m' => 'assets/images/vietnam-danang.jpg',
        'phuket-phi-phi-island-escape-4h3m' => 'assets/images/thailand-island.jpg',
        'singapore-jewel-sentosa-express-3h2m' => 'assets/images/singapore-jewel.jpg',
    ];

    /**
     * @var array<string, string>
     */
    private const array CATEGORY_SLUG_PRIMARY_ASSETS = [
        'singapore' => 'assets/images/singapore-hero.jpg',
        'thailand' => 'assets/images/thailand-hero.jpg',
        'vietnam' => 'assets/images/vietnam-hero.jpg',
    ];

    /**
     * @var array<string, string>
     */
    private const array GALLERY_CATEGORY_SLUG_PRIMARY_ASSETS = [
        'dubai' => 'assets/gallery/Dubai/01-desert-safari-dubai.jpg',
        'japan' => 'assets/gallery/Japan/01-rombongan-pohon-sakura-jepang.jpg',
        'thailand' => 'assets/gallery/Thailand/01-rombongan-wat-arun-bangkok.jpg',
        'tiongkok' => 'assets/gallery/Tiongkok/01-heaven-gate-gunung-tianmen-zhangjiajie.jpg',
        'singapore' => 'assets/images/singapore-hero.jpg',
        'vietnam' => 'assets/images/vietnam-hero.jpg',
        'momen-peserta' => 'assets/images/travelers-group.jpg',
    ];

    private const string DEFAULT_FALLBACK_ASSET = 'assets/images/travelers-group.jpg';

    /**
     * Build Filament form state for the model's SEO relation.
     *
     * @return array{
     *     title: ?string,
     *     description: ?string,
     *     author: ?string,
     *     robots: ?string,
     *     canonical_url: ?string
     * }
     */
    public function getFormState(Tour|TourCategory $model): array
    {
        $seo = $model->seo;

        return [
            'title' => $this->normalizeNullableString($seo?->title),
            'description' => $this->normalizeNullableString($seo?->description),
            'author' => $this->normalizeNullableString($seo?->author),
            'robots' => $this->normalizeNullableString($seo?->getAttributes()['robots'] ?? null),
            'canonical_url' => $this->normalizeNullableString($seo?->getAttributes()['canonical_url'] ?? null),
        ];
    }

    /**
     * Synchronize a TourCategory's Spatie SEO image metadata and persist its relative path to laravel-seo.
     */
    public function syncCategorySeoMedia(TourCategory $tourCategory): void
    {
        $tourCategory->unsetRelation('media');
        $seoImageMedia = $tourCategory->getSeoImageMedia();
        $existingSeo = $tourCategory->seo()->first();
        $previousImage = $this->normalizeImageValue($existingSeo?->image);

        if ($seoImageMedia !== null) {
            $altText = $this->normalizeNullableString($existingSeo?->title)
                ?? "Paket Tour {$tourCategory->name}";

            if (
                $seoImageMedia->name !== $altText
                || $seoImageMedia->getCustomProperty('alt') !== $altText
            ) {
                $seoImageMedia->name = $altText;
                $seoImageMedia->setCustomProperty('alt', $altText);
                $seoImageMedia->saveQuietly();
            }
        }

        $resolvedImage = $seoImageMedia !== null
            ? ltrim($seoImageMedia->getPathRelativeToRoot(), '/')
            : null;

        if ($existingSeo !== null) {
            if ($previousImage !== $resolvedImage) {
                $existingSeo->image = $resolvedImage;
                $existingSeo->save();
            }
        } else {
            $defaults = $this->buildDefaultAttributesForCategory($tourCategory);
            $defaults['image'] = $resolvedImage;
            $tourCategory->seo()->create($defaults);
        }

        $tourCategory->unsetRelation('seo');

        if ($previousImage !== null && $previousImage !== $resolvedImage) {
            $this->deleteOrphanedImageIfUnused($previousImage);
        }
    }

    /**
     * Sync SEO attributes automatically from a Tour record's fields and primary Spatie photo.
     */
    public function syncAutomaticForTour(Tour $tour): void
    {
        $automaticAttributes = $this->buildDefaultAttributesForTour($tour);

        $this->persistSeoRecord($tour, $automaticAttributes, $automaticAttributes);
    }

    /**
     * Sync SEO attributes automatically from a HomeHero record's fields and Spatie hero image.
     */
    public function syncAutomaticForHomeHero(HomeHero $homeHero): void
    {
        $homeHero->unsetRelation('media');
        $automaticAttributes = $this->buildDefaultAttributesForHomeHero($homeHero);

        $this->persistSeoRecord($homeHero, $automaticAttributes, $automaticAttributes);
    }

    /**
     * Sync SEO attributes automatically from a GalleryCategory record's fields and Spatie cover/gallery image.
     */
    public function syncAutomaticForGalleryCategory(GalleryCategory $galleryCategory): void
    {
        $galleryCategory->unsetRelation('media');
        $coverMedia = $galleryCategory->getCoverImageMedia();

        if ($coverMedia !== null) {
            $altText = $galleryCategory->getSeoImageAlt();

            if ($coverMedia->name !== $altText || $coverMedia->getCustomProperty('alt') !== $altText) {
                $coverMedia->name = $altText;
                $coverMedia->setCustomProperty('alt', $altText);
                $coverMedia->saveQuietly();
            }
        }

        $automaticAttributes = $this->buildDefaultAttributesForGalleryCategory($galleryCategory);

        $this->persistSeoRecord($galleryCategory, $automaticAttributes, $automaticAttributes);
    }

    /**
     * Sync SEO attributes automatically from a Gallery record's fields and Spatie media (photo/poster/video).
     */
    public function syncAutomaticForGallery(Gallery $gallery): void
    {
        $gallery->unsetRelation('media');
        $altText = $gallery->getImageAlt();

        foreach ([$gallery->getImageMedia(), $gallery->getVideoMedia()] as $mediaItem) {
            if ($mediaItem !== null && ($mediaItem->name !== $altText || $mediaItem->getCustomProperty('alt') !== $altText)) {
                $mediaItem->name = $altText;
                $mediaItem->setCustomProperty('alt', $altText);
                $mediaItem->saveQuietly();
            }
        }

        $automaticAttributes = $this->buildDefaultAttributesForGallery($gallery);

        $this->persistSeoRecord($gallery, $automaticAttributes, $automaticAttributes);
    }

    /**
     * Sync SEO attributes for a Tour record.
     *
     * @param  array<string, mixed>  $rawSeoData
     */
    public function syncForTour(Tour $tour, array $rawSeoData, bool $fillMissingDefaults = false): void
    {
        $defaults = $fillMissingDefaults
            ? $this->buildDefaultAttributesForTour($tour)
            : [];

        $this->persistSeoRecord($tour, $rawSeoData, $defaults);
    }

    /**
     * Sync SEO attributes for a TourCategory record.
     *
     * @param  array<string, mixed>  $rawSeoData
     */
    public function syncForTourCategory(TourCategory $tourCategory, array $rawSeoData, bool $fillMissingDefaults = false): void
    {
        $defaults = $fillMissingDefaults
            ? $this->buildDefaultAttributesForCategory($tourCategory)
            : [];

        $this->persistSeoRecord($tourCategory, $rawSeoData, $defaults);
    }

    /**
     * Populate missing SEO attributes for an existing Tour idempotently without overwriting edits.
     */
    public function seedMissingForTour(Tour $tour): void
    {
        $existingSeo = $tour->seo()->first();
        $defaults = $this->buildDefaultAttributesForTour($tour);
        $existingImage = $this->normalizeImageValue($existingSeo?->image);
        $primaryPhoto = $tour->getPrimaryPhotoMedia();

        $resolvedImage = ($primaryPhoto !== null && ($existingImage === null || $this->isPublicStorageImagePath($existingImage)))
            ? ltrim($primaryPhoto->getPathRelativeToRoot(), '/')
            : ($existingImage ?? $defaults['image']);

        $attributes = [
            'title' => $this->normalizeNullableString($existingSeo?->title) ?? $defaults['title'],
            'description' => $this->normalizeNullableString($existingSeo?->description) ?? $defaults['description'],
            'image' => $resolvedImage,
            'author' => $this->normalizeNullableString($existingSeo?->author) ?? $defaults['author'],
            'robots' => $this->normalizeNullableString($existingSeo?->getAttributes()['robots'] ?? null) ?? $defaults['robots'],
            'canonical_url' => $this->normalizeNullableString($existingSeo?->getAttributes()['canonical_url'] ?? null),
        ];

        $tour->seo()->updateOrCreate([], $attributes);
        $tour->unsetRelation('seo');

        if ($existingImage !== null && $existingImage !== $resolvedImage) {
            $this->deleteOrphanedImageIfUnused($existingImage);
        }
    }

    /**
     * Populate missing SEO attributes and Spatie SEO media for an existing TourCategory idempotently without overwriting edits.
     */
    public function seedMissingForTourCategory(TourCategory $tourCategory): void
    {
        $existingSeo = $tourCategory->seo()->first();
        $existingImage = $this->normalizeImageValue($existingSeo?->image);
        $seoImageMedia = $tourCategory->getSeoImageMedia();

        if ($seoImageMedia === null) {
            $defaultAssetPath = $this->defaultAssetPathForCategory($tourCategory);
            $sourcePath = public_path($defaultAssetPath);

            if (File::exists($sourcePath)) {
                $altText = $this->normalizeNullableString($existingSeo?->title)
                    ?? "Paket Tour {$tourCategory->name}";

                $seoImageMedia = $tourCategory
                    ->addMedia($sourcePath)
                    ->preservingOriginal()
                    ->usingName($altText)
                    ->usingFileName(basename($defaultAssetPath))
                    ->withCustomProperties(['alt' => $altText])
                    ->toMediaCollection(TourCategory::SEO_IMAGE_MEDIA_COLLECTION, 'public');

                $tourCategory->unsetRelation('media');
            }
        }

        $defaults = $this->buildDefaultAttributesForCategory($tourCategory);
        $resolvedImage = ($seoImageMedia !== null && ($existingImage === null || $this->isPublicStorageImagePath($existingImage)))
            ? ltrim($seoImageMedia->getPathRelativeToRoot(), '/')
            : ($existingImage ?? $defaults['image']);

        $attributes = [
            'title' => $this->normalizeNullableString($existingSeo?->title) ?? $defaults['title'],
            'description' => $this->normalizeNullableString($existingSeo?->description) ?? $defaults['description'],
            'image' => $resolvedImage,
            'author' => $this->normalizeNullableString($existingSeo?->author) ?? $defaults['author'],
            'robots' => $this->normalizeNullableString($existingSeo?->getAttributes()['robots'] ?? null) ?? $defaults['robots'],
            'canonical_url' => $this->normalizeNullableString($existingSeo?->getAttributes()['canonical_url'] ?? null),
        ];

        $tourCategory->seo()->updateOrCreate([], $attributes);
        $tourCategory->unsetRelation('seo');

        if ($existingImage !== null && $existingImage !== $resolvedImage) {
            $this->deleteOrphanedImageIfUnused($existingImage);
        }
    }

    public function defaultDescriptionForTour(Tour $tour): string
    {
        if ($tour->description !== null && trim($tour->description) !== '') {
            return Str::limit(trim($tour->description), 160);
        }

        $categoryName = $tour->category?->name ?? $tour->place_to;

        return Str::limit(
            "Paket tour {$tour->name} ({$tour->place_from} menuju {$tour->place_to}) kategori {$categoryName} bersama Renas Tour.",
            160,
        );
    }

    public function defaultDescriptionForCategory(TourCategory $tourCategory): string
    {
        return "Temukan pilihan paket tour {$tourCategory->name} terbaik bersama Renas Tour dengan jadwal keberangkatan fleksibel, hotel pilihan, dan pendampingan tour leader.";
    }

    public function defaultDescriptionForHomeHero(HomeHero $homeHero): string
    {
        if ($homeHero->caption !== null && trim($homeHero->caption) !== '') {
            return Str::limit(trim($homeHero->caption), 160);
        }

        if ($homeHero->kicker !== null && trim($homeHero->kicker) !== '') {
            return Str::limit(trim($homeHero->kicker).' — '.trim($homeHero->title), 160);
        }

        return (string) config('seo.description.fallback');
    }

    public function defaultDescriptionForGalleryCategory(GalleryCategory $galleryCategory): string
    {
        if ($galleryCategory->description !== null && trim($galleryCategory->description) !== '') {
            return Str::limit(trim($galleryCategory->description), 160);
        }

        return Str::limit(
            "Dokumentasi foto perjalanan kategori {$galleryCategory->name} bersama Renas Tour.",
            160,
        );
    }

    public function defaultDescriptionForGallery(Gallery $gallery): string
    {
        if ($gallery->description !== null && trim($gallery->description) !== '') {
            return Str::limit(trim($gallery->description), 160);
        }

        $mediaLabel = $gallery->isVideo() ? 'video' : 'foto';
        $location = $gallery->getDisplayLocation();
        $categoryName = $gallery->category?->name;

        if ($categoryName !== null && strcasecmp($location, $categoryName) !== 0) {
            return Str::limit(
                "Dokumentasi {$mediaLabel} {$gallery->title} di {$location} ({$categoryName}) bersama Renas Tour.",
                160,
            );
        }

        return Str::limit(
            "Dokumentasi {$mediaLabel} {$gallery->title} ({$location}) bersama Renas Tour.",
            160,
        );
    }

    public function defaultAssetPathForTour(Tour $tour): string
    {
        $categorySlug = $tour->category?->slug ?? '';

        return self::TOUR_SLUG_PRIMARY_ASSETS[$tour->slug]
            ?? self::CATEGORY_SLUG_PRIMARY_ASSETS[$categorySlug]
            ?? self::DEFAULT_FALLBACK_ASSET;
    }

    public function defaultAssetPathForCategory(TourCategory $tourCategory): string
    {
        return self::CATEGORY_SLUG_PRIMARY_ASSETS[$tourCategory->slug]
            ?? self::DEFAULT_FALLBACK_ASSET;
    }

    public function defaultAssetPathForGalleryCategory(GalleryCategory $galleryCategory): string
    {
        return self::GALLERY_CATEGORY_SLUG_PRIMARY_ASSETS[$galleryCategory->slug]
            ?? self::DEFAULT_FALLBACK_ASSET;
    }

    public function defaultAssetPathForGallery(Gallery $gallery): string
    {
        $categorySlug = $gallery->category?->slug ?? '';

        return self::GALLERY_CATEGORY_SLUG_PRIMARY_ASSETS[$categorySlug]
            ?? self::DEFAULT_FALLBACK_ASSET;
    }

    /**
     * Resolve a stored SEO image into a valid public relative path or absolute URL for laravel-seo tags.
     */
    public function resolveImageForTag(?string $storedImage, string $fallbackAssetPath): string
    {
        $normalizedImage = $this->normalizeImageValue($storedImage);

        if ($normalizedImage !== null) {
            if (preg_match('/^https?:\/\//i', $normalizedImage) === 1) {
                return $normalizedImage;
            }

            if ($this->isPublicStorageImagePath($normalizedImage) || $this->isSpatieMediaRelativePath($normalizedImage)) {
                $publicStorageRelative = 'storage/'.$normalizedImage;

                if (is_file(public_path($publicStorageRelative))) {
                    return $publicStorageRelative;
                }

                if (Storage::disk('public')->exists($normalizedImage)) {
                    return Storage::disk('public')->url($normalizedImage);
                }
            }

            if (str_starts_with($normalizedImage, 'assets/') && is_file(public_path($normalizedImage))) {
                return $normalizedImage;
            }
        }

        return $fallbackAssetPath;
    }

    /**
     * Avoid duplicating the site suffix when the title already includes "Renas Tour".
     */
    public function shouldEnableTitleSuffix(?string $resolvedTitle): bool
    {
        if ($resolvedTitle === null) {
            return true;
        }

        return stripos($resolvedTitle, self::DEFAULT_AUTHOR) === false;
    }

    /**
     * Delete a managed SEO image from public storage if no other SEO records reference it.
     */
    public function deleteOrphanedImageIfUnused(?string $imagePath): void
    {
        $normalizedPath = $this->normalizeImageValue($imagePath);

        if ($normalizedPath === null || ! $this->isPublicStorageImagePath($normalizedPath)) {
            return;
        }

        if (DB::table('seo')->where('image', $normalizedPath)->exists()) {
            return;
        }

        Storage::disk('public')->delete($normalizedPath);
    }

    /**
     * Copy a bundled public asset into the managed public SEO image directory when missing.
     */
    public function ensureDefaultSeoImageExists(string $assetPath): ?string
    {
        $fileName = basename($assetPath);

        if ($fileName === '' || str_contains($fileName, '..')) {
            return null;
        }

        $targetPath = self::IMAGE_STORAGE_DIRECTORY.'/'.$fileName;
        $publicDisk = Storage::disk('public');

        if (! $publicDisk->exists($targetPath)) {
            $sourcePath = public_path($assetPath);

            if (! File::exists($sourcePath)) {
                return null;
            }

            $publicDisk->put($targetPath, File::get($sourcePath));
        }

        return $targetPath;
    }

    /**
     * @param  array<string, mixed>  $rawSeoData
     * @param  array<string, ?string>  $defaults
     */
    private function persistSeoRecord(Tour|TourCategory|HomeHero|GalleryCategory|Gallery $model, array $rawSeoData, array $defaults): void
    {
        $existingSeo = $model->seo()->first();
        $previousImage = $this->normalizeImageValue($existingSeo?->image);

        $title = $this->normalizeNullableString($rawSeoData['title'] ?? null) ?? ($defaults['title'] ?? null);
        $description = $this->normalizeNullableString($rawSeoData['description'] ?? null) ?? ($defaults['description'] ?? null);
        $author = $this->normalizeNullableString($rawSeoData['author'] ?? null) ?? ($defaults['author'] ?? null);
        $robots = $this->normalizeRobots($rawSeoData['robots'] ?? null) ?? ($defaults['robots'] ?? null);
        $canonicalUrl = $this->normalizeCanonicalUrl($rawSeoData['canonical_url'] ?? null);

        $hasExplicitImageKey = array_key_exists('image', $rawSeoData);
        $normalizedImage = $hasExplicitImageKey
            ? $this->normalizeImageValue($rawSeoData['image'])
            : $previousImage;

        if ($normalizedImage === null && array_key_exists('image', $defaults)) {
            $normalizedImage = $defaults['image'];
        }

        $model->seo()->updateOrCreate([], [
            'title' => $title,
            'description' => $description,
            'image' => $normalizedImage,
            'author' => $author,
            'robots' => $robots,
            'canonical_url' => $canonicalUrl,
        ]);

        $model->unsetRelation('seo');

        if ($previousImage !== null && $previousImage !== $normalizedImage) {
            DB::afterCommit(function () use ($previousImage): void {
                $this->deleteOrphanedImageIfUnused($previousImage);
            });
        }
    }

    /**
     * @return array{title: string, description: string, image: ?string, author: string, robots: string}
     */
    private function buildDefaultAttributesForTour(Tour $tour): array
    {
        $primaryPhoto = $tour->getPrimaryPhotoMedia();
        $primaryImage = $primaryPhoto !== null
            ? ltrim($primaryPhoto->getPathRelativeToRoot(), '/')
            : $this->ensureDefaultSeoImageExists($this->defaultAssetPathForTour($tour));

        return [
            'title' => $tour->name,
            'description' => $this->defaultDescriptionForTour($tour),
            'image' => $primaryImage,
            'author' => self::DEFAULT_AUTHOR,
            'robots' => SeoRobots::IndexFollow->value,
        ];
    }

    /**
     * @return array{title: string, description: string, image: ?string, author: string, robots: string}
     */
    private function buildDefaultAttributesForCategory(TourCategory $tourCategory): array
    {
        $seoImageMedia = $tourCategory->getSeoImageMedia();
        $seoImage = $seoImageMedia !== null
            ? ltrim($seoImageMedia->getPathRelativeToRoot(), '/')
            : null;

        return [
            'title' => "Paket Tour {$tourCategory->name}",
            'description' => $this->defaultDescriptionForCategory($tourCategory),
            'image' => $seoImage,
            'author' => self::DEFAULT_AUTHOR,
            'robots' => SeoRobots::IndexFollow->value,
        ];
    }

    /**
     * @return array{title: string, description: string, image: ?string, author: string, robots: string, canonical_url: string}
     */
    private function buildDefaultAttributesForHomeHero(HomeHero $homeHero): array
    {
        $heroMedia = $homeHero->getHeroMedia();
        $heroImage = $heroMedia !== null
            ? ltrim($heroMedia->getPathRelativeToRoot(), '/')
            : null;

        return [
            'title' => $homeHero->title,
            'description' => $this->defaultDescriptionForHomeHero($homeHero),
            'image' => $heroImage,
            'author' => self::DEFAULT_AUTHOR,
            'robots' => SeoRobots::IndexFollow->value,
            'canonical_url' => route('visitor.home'),
        ];
    }

    /**
     * @return array{title: string, description: string, image: ?string, author: string, robots: string, canonical_url: string}
     */
    private function buildDefaultAttributesForGalleryCategory(GalleryCategory $galleryCategory): array
    {
        $coverMedia = $galleryCategory->getCoverImageMedia();
        $primaryGalleryMedia = $coverMedia === null ? $galleryCategory->getPrimaryGalleryMedia() : null;
        $resolvedImage = $coverMedia !== null
            ? ltrim($coverMedia->getPathRelativeToRoot(), '/')
            : ($primaryGalleryMedia !== null
                ? ltrim($primaryGalleryMedia->getPathRelativeToRoot(), '/')
                : $this->ensureDefaultSeoImageExists($this->defaultAssetPathForGalleryCategory($galleryCategory)));

        return [
            'title' => "Gallery {$galleryCategory->name}",
            'description' => $this->defaultDescriptionForGalleryCategory($galleryCategory),
            'image' => $resolvedImage,
            'author' => self::DEFAULT_AUTHOR,
            'robots' => SeoRobots::IndexFollow->value,
            'canonical_url' => route('visitor.gallery', ['cat' => $galleryCategory->slug]),
        ];
    }

    /**
     * @return array{title: string, description: string, image: ?string, author: string, robots: string, canonical_url: string}
     */
    private function buildDefaultAttributesForGallery(Gallery $gallery): array
    {
        $imageMedia = $gallery->getImageMedia();
        $categoryCoverMedia = $imageMedia === null && $gallery->isVideo()
            ? $gallery->category?->getCoverImageMedia()
            : null;
        $resolvedImage = $imageMedia !== null
            ? ltrim($imageMedia->getPathRelativeToRoot(), '/')
            : ($categoryCoverMedia !== null
                ? ltrim($categoryCoverMedia->getPathRelativeToRoot(), '/')
                : $this->ensureDefaultSeoImageExists($this->defaultAssetPathForGallery($gallery)));

        $categorySlug = $gallery->category?->slug;

        return [
            'title' => $gallery->title,
            'description' => $this->defaultDescriptionForGallery($gallery),
            'image' => $resolvedImage,
            'author' => self::DEFAULT_AUTHOR,
            'robots' => SeoRobots::IndexFollow->value,
            'canonical_url' => $categorySlug !== null
                ? route('visitor.gallery', ['cat' => $categorySlug])
                : route('visitor.gallery'),
        ];
    }

    private function isPublicStorageImagePath(string $path): bool
    {
        $managedPrefix = self::IMAGE_STORAGE_DIRECTORY.'/';

        return str_starts_with($path, $managedPrefix) && ! str_contains($path, '..');
    }

    private function isSpatieMediaRelativePath(string $path): bool
    {
        return preg_match('/^\d+\/[^\/]+$/', $path) === 1 && ! str_contains($path, '..');
    }

    private function normalizeImageValue(mixed $value): ?string
    {
        if (is_array($value)) {
            $value = reset($value);
        }

        return $this->normalizeNullableString($value);
    }

    private function normalizeRobots(mixed $value): ?string
    {
        if ($value instanceof SeoRobots) {
            return $value->value;
        }

        $trimmedValue = $this->normalizeNullableString($value);

        if ($trimmedValue === null) {
            return null;
        }

        return in_array($trimmedValue, SeoRobots::values(), true) ? $trimmedValue : null;
    }

    private function normalizeCanonicalUrl(mixed $value): ?string
    {
        $trimmedUrl = $this->normalizeNullableString($value);

        if ($trimmedUrl === null) {
            return null;
        }

        if (filter_var($trimmedUrl, FILTER_VALIDATE_URL) === false) {
            return null;
        }

        $scheme = parse_url($trimmedUrl, PHP_URL_SCHEME);

        if (! is_string($scheme) || ! in_array(strtolower($scheme), ['http', 'https'], true)) {
            return null;
        }

        return $trimmedUrl;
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
