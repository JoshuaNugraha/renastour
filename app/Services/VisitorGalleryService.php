<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\GalleryMediaType;
use App\Models\Gallery;
use App\Models\GalleryCategory;
use Illuminate\Database\Eloquent\Collection;
use RalphJSmit\Laravel\SEO\SchemaCollection;
use RalphJSmit\Laravel\SEO\Support\SEOData;

class VisitorGalleryService
{
    public function __construct(
        private readonly SeoService $seoService,
    ) {}

    /**
     * Build the dynamic gallery payload, filter state, and SEO context for the visitor /gallery page.
     *
     * @param  array{cat?: ?string}  $filters
     * @return array{
     *     banner_subtitle: string,
     *     categories: list<array{id: int, name: string, slug: string, items_count: int}>,
     *     items: list<array{
     *         id: int,
     *         media_type: string,
     *         is_video: bool,
     *         title: string,
     *         slug: string,
     *         category_slug: string,
     *         category_name: string,
     *         location: string,
     *         alt: string,
     *         description: ?string,
     *         image_url: ?string,
     *         image_storage_path: ?string,
     *         video_url: ?string,
     *         video_mime_type: ?string,
     *         upload_date: string,
     *         is_wide: bool
     *     }>,
     *     active_category: string,
     *     selected_category: ?GalleryCategory,
     *     seo_image_alt: string
     * }
     */
    public function getGalleryData(array $filters = []): array
    {
        /** @var Collection<int, GalleryCategory> $categories */
        $categories = GalleryCategory::query()
            ->with(['seo', 'media'])
            ->orderBy('sequence')
            ->orderBy('id')
            ->get();

        /** @var Collection<int, Gallery> $activeGalleries */
        $activeGalleries = Gallery::query()
            ->active()
            ->with(['category:id,name,slug', 'media', 'seo'])
            ->orderBy('sequence')
            ->orderBy('id')
            ->get();

        $galleriesByCategoryId = $activeGalleries->groupBy('category_id');
        $categoryPayload = [];

        foreach ($categories as $category) {
            /** @var Collection<int, Gallery> $categoryGalleries */
            $categoryGalleries = $galleriesByCategoryId->get($category->id, new Collection);

            $categoryPayload[] = [
                'id' => (int) $category->id,
                'name' => $category->name,
                'slug' => $category->slug,
                'items_count' => $categoryGalleries->count(),
            ];
        }

        $itemsPayload = [];

        foreach ($activeGalleries as $gallery) {
            $imageMedia = $gallery->getImageMedia();
            $videoMedia = $gallery->isVideo() ? $gallery->getVideoMedia() : null;
            $isVideo = $gallery->isVideo() && $videoMedia !== null;
            $storagePath = $imageMedia !== null
                ? ltrim($imageMedia->getPathRelativeToRoot(), '/')
                : null;
            $imageUrl = $isVideo
                ? $imageMedia?->getUrl()
                : ($imageMedia?->getUrl() ?? asset($this->seoService->defaultAssetPathForGallery($gallery)));

            $itemsPayload[] = [
                'id' => (int) $gallery->id,
                'media_type' => $isVideo ? GalleryMediaType::Video->value : GalleryMediaType::Image->value,
                'is_video' => $isVideo,
                'title' => $gallery->title,
                'slug' => (string) $gallery->slug,
                'category_slug' => $gallery->category?->slug ?? 'lainnya',
                'category_name' => $gallery->category?->name ?? 'Lainnya',
                'location' => $gallery->getDisplayLocation(),
                'alt' => $gallery->getImageAlt(),
                'description' => $gallery->description !== null && trim($gallery->description) !== ''
                    ? trim($gallery->description)
                    : null,
                'image_url' => $imageUrl,
                'image_storage_path' => $storagePath,
                'video_url' => $videoMedia?->getUrl(),
                'video_mime_type' => $videoMedia?->mime_type,
                'upload_date' => ($gallery->created_at ?? now())->toAtomString(),
                'is_wide' => $gallery->is_wide,
            ];
        }

        $selectedCategory = $this->resolveSelectedCategory($filters['cat'] ?? null, $categories);
        $activeCategorySlug = $selectedCategory !== null ? $selectedCategory->slug : 'All';

        if ($selectedCategory !== null) {
            /** @var Collection<int, Gallery> $selectedGalleries */
            $selectedGalleries = $galleriesByCategoryId->get($selectedCategory->id, new Collection);
            $selectedCategory->setRelation('activeGalleries', $selectedGalleries);
        }

        $seoImageAlt = $selectedCategory !== null
            ? $selectedCategory->getSeoImageAlt()
            : ($itemsPayload[0]['alt'] ?? 'Gallery Perjalanan — Renas Tour');

        return [
            'banner_subtitle' => $this->buildBannerSubtitle($selectedCategory, $categoryPayload),
            'categories' => $categoryPayload,
            'items' => $itemsPayload,
            'active_category' => $activeCategorySlug,
            'selected_category' => $selectedCategory,
            'seo_image_alt' => $seoImageAlt,
        ];
    }

    /**
     * Build SEO metadata (including ImageGallery JSON-LD with ImageObject and VideoObject) for /gallery.
     *
     * @param  array{
     *     banner_subtitle: string,
     *     items: list<array{
     *         is_video: bool,
     *         title: string,
     *         location: string,
     *         alt: string,
     *         description: ?string,
     *         image_url: ?string,
     *         image_storage_path: ?string,
     *         video_url: ?string,
     *         upload_date: string
     *     }>,
     *     seo_image_alt: string
     * }  $galleryData
     */
    public function buildGalleryPageSeoData(array $galleryData): SEOData
    {
        $galleryUrl = route('visitor.gallery');
        $fallbackImage = (string) config('seo.image.fallback', 'assets/images/singapore-hero.jpg');
        $primaryStoragePath = null;

        foreach ($galleryData['items'] as $item) {
            if ($item['image_storage_path'] !== null) {
                $primaryStoragePath = $item['image_storage_path'];
                break;
            }
        }

        $resolvedImage = $this->seoService->resolveImageForTag($primaryStoragePath, $fallbackImage);
        $fallbackThumbnailUrl = preg_match('/^https?:\/\//i', $resolvedImage) === 1
            ? $resolvedImage
            : asset($resolvedImage);

        $mediaObjects = [];

        foreach ($galleryData['items'] as $item) {
            if ($item['is_video'] && $item['video_url'] !== null) {
                $mediaObjects[] = [
                    '@type' => 'VideoObject',
                    'name' => $item['title'],
                    'description' => $item['description'] ?? $item['alt'],
                    'contentUrl' => $item['video_url'],
                    'thumbnailUrl' => $item['image_url'] ?? $fallbackThumbnailUrl,
                    'uploadDate' => $item['upload_date'],
                    'contentLocation' => [
                        '@type' => 'Place',
                        'name' => $item['location'],
                    ],
                ];

                continue;
            }

            if ($item['image_url'] === null) {
                continue;
            }

            $mediaObjects[] = [
                '@type' => 'ImageObject',
                'name' => $item['title'],
                'url' => $item['image_url'],
                'caption' => $item['alt'],
                'description' => $item['description'] ?? $item['alt'],
                'contentLocation' => [
                    '@type' => 'Place',
                    'name' => $item['location'],
                ],
            ];
        }

        if ($mediaObjects === []) {
            $mediaObjects = [[
                '@type' => 'ImageObject',
                'name' => 'Gallery Perjalanan — Renas Tour',
                'url' => $fallbackThumbnailUrl,
                'caption' => $galleryData['seo_image_alt'],
                'description' => $galleryData['banner_subtitle'],
            ]];
        }

        $schema = SchemaCollection::initialize()->add(static fn (): array => [
            '@context' => 'https://schema.org',
            '@type' => 'ImageGallery',
            'name' => 'Gallery Perjalanan — Renas Tour',
            'description' => $galleryData['banner_subtitle'],
            'url' => $galleryUrl,
            'associatedMedia' => $mediaObjects,
        ]);

        return new SEOData(
            title: 'Gallery Perjalanan',
            description: $galleryData['banner_subtitle'],
            author: SeoService::DEFAULT_AUTHOR,
            image: $resolvedImage,
            url: $galleryUrl,
            schema: $schema,
            canonical_url: $galleryUrl,
        );
    }

    /**
     * @param  Collection<int, GalleryCategory>  $categories
     */
    private function resolveSelectedCategory(?string $requestedCategory, Collection $categories): ?GalleryCategory
    {
        if ($requestedCategory === null || trim($requestedCategory) === '' || strcasecmp(trim($requestedCategory), 'All') === 0) {
            return null;
        }

        $normalizedTarget = mb_strtolower(trim($requestedCategory));

        foreach ($categories as $category) {
            if (
                mb_strtolower($category->slug) === $normalizedTarget
                || mb_strtolower($category->name) === $normalizedTarget
            ) {
                return $category;
            }
        }

        return null;
    }

    /**
     * @param  list<array{id: int, name: string, slug: string, items_count: int}>  $categories
     */
    private function buildBannerSubtitle(?GalleryCategory $selectedCategory, array $categories): string
    {
        if ($selectedCategory !== null) {
            return $this->seoService->defaultDescriptionForGalleryCategory($selectedCategory);
        }

        $categoryNames = array_values(array_filter(
            array_map(static fn (array $category): string => trim($category['name']), $categories),
            static fn (string $name): bool => $name !== '',
        ));

        if ($categoryNames === []) {
            return 'Dokumentasi destinasi pilihan dan keceriaan peserta Renas Tour di berbagai destinasi Asia.';
        }

        if (count($categoryNames) === 1) {
            return "Dokumentasi destinasi pilihan dan keceriaan peserta Renas Tour untuk kategori {$categoryNames[0]}.";
        }

        $lastCategory = array_pop($categoryNames);

        return 'Dokumentasi destinasi pilihan dan keceriaan peserta Renas Tour di '.implode(', ', $categoryNames).", dan {$lastCategory}.";
    }
}
