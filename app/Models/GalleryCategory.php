<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasAuditUsers;
use App\Services\SeoService;
use Database\Factories\GalleryCategoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use RalphJSmit\Laravel\SEO\SchemaCollection;
use RalphJSmit\Laravel\SEO\Support\HasSEO;
use RalphJSmit\Laravel\SEO\Support\SEOData;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Sluggable\HasSlug;
use Spatie\Sluggable\SlugOptions;

#[Fillable([
    'name',
    'slug',
    'description',
    'image_alt',
    'sequence',
])]
class GalleryCategory extends Model implements HasMedia
{
    /** @use HasFactory<GalleryCategoryFactory> */
    use HasAuditUsers, HasFactory, HasSEO, HasSlug, InteractsWithMedia;

    public const string COVER_IMAGE_MEDIA_COLLECTION = 'cover_image';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'sequence' => 0,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sequence' => 'integer',
        ];
    }

    protected static function booting(): void
    {
        static::deleting(static function (self $galleryCategory): ?bool {
            if (! $galleryCategory->canBeDeleted(fresh: true)) {
                return false;
            }

            return null;
        });
    }

    protected static function booted(): void
    {
        static::deleted(static function (self $galleryCategory): void {
            $imagePath = $galleryCategory->seo()->value('image');
            $galleryCategory->seo()->delete();

            if (is_string($imagePath) && $imagePath !== '') {
                DB::afterCommit(static function () use ($imagePath): void {
                    app(SeoService::class)->deleteOrphanedImageIfUnused($imagePath);
                });
            }
        });
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(self::COVER_IMAGE_MEDIA_COLLECTION)
            ->singleFile()
            ->useDisk('public')
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp']);
    }

    public function shouldDeletePreservingMedia(): bool
    {
        if (! $this->canBeDeleted(fresh: true)) {
            return true;
        }

        return $this->deletePreservingMedia;
    }

    public function getCoverImageMedia(): ?Media
    {
        $media = $this->getFirstMedia(self::COVER_IMAGE_MEDIA_COLLECTION);

        return $media instanceof Media ? $media : null;
    }

    public function getPrimaryGalleryMedia(): ?Media
    {
        if ($this->relationLoaded('activeGalleries')) {
            foreach ($this->activeGalleries as $gallery) {
                $media = $gallery->getImageMedia();

                if ($media !== null) {
                    return $media;
                }
            }

            return null;
        }

        if ($this->relationLoaded('galleries')) {
            foreach ($this->galleries as $gallery) {
                if (! $gallery->is_active) {
                    continue;
                }

                $media = $gallery->getImageMedia();

                if ($media !== null) {
                    return $media;
                }
            }

            return null;
        }

        $galleries = $this->activeGalleries()->with('media')->get();

        foreach ($galleries as $gallery) {
            $media = $gallery->getImageMedia();

            if ($media !== null) {
                return $media;
            }
        }

        return null;
    }

    public function getSeoImageAlt(): string
    {
        if ($this->image_alt !== null && trim($this->image_alt) !== '') {
            return trim($this->image_alt);
        }

        $coverMedia = $this->getCoverImageMedia();
        $customAlt = $coverMedia?->getCustomProperty('alt');

        if (is_string($customAlt) && trim($customAlt) !== '') {
            return trim($customAlt);
        }

        if ($this->relationLoaded('activeGalleries')) {
            $firstGallery = $this->activeGalleries->first();

            if ($firstGallery instanceof Gallery) {
                return $firstGallery->getImageAlt();
            }
        }

        return filled($this->seo?->title)
            ? (string) $this->seo->title
            : "Gallery {$this->name}";
    }

    public function enableTitleSuffix(): bool
    {
        $resolvedTitle = filled($this->seo?->title)
            ? (string) $this->seo->title
            : "Gallery {$this->name}";

        return app(SeoService::class)->shouldEnableTitleSuffix($resolvedTitle);
    }

    public function getDynamicSEOData(): SEOData
    {
        $seoService = app(SeoService::class);
        $seo = $this->seo;

        $title = filled($seo?->title) ? (string) $seo->title : "Gallery {$this->name}";
        $description = filled($seo?->description)
            ? (string) $seo->description
            : $seoService->defaultDescriptionForGalleryCategory($this);
        $author = filled($seo?->author) ? (string) $seo->author : SeoService::DEFAULT_AUTHOR;

        $coverMedia = $this->getCoverImageMedia();
        $primaryGalleryMedia = $coverMedia === null ? $this->getPrimaryGalleryMedia() : null;
        $rawImage = $coverMedia !== null
            ? ltrim($coverMedia->getPathRelativeToRoot(), '/')
            : ($primaryGalleryMedia !== null
                ? ltrim($primaryGalleryMedia->getPathRelativeToRoot(), '/')
                : $seo?->image);

        $image = $seoService->resolveImageForTag($rawImage, $seoService->defaultAssetPathForGalleryCategory($this));
        $robots = filled($seo?->getAttributes()['robots'] ?? null)
            ? (string) $seo->getAttributes()['robots']
            : null;
        $categoryUrl = route('visitor.gallery', ['cat' => $this->slug]);
        $canonicalUrl = filled($seo?->getAttributes()['canonical_url'] ?? null)
            ? (string) $seo->getAttributes()['canonical_url']
            : $categoryUrl;

        $activeGalleries = $this->relationLoaded('activeGalleries')
            ? $this->activeGalleries
            : $this->activeGalleries()->with('media')->get();

        $mediaObjects = [];
        $fallbackUrl = preg_match('/^https?:\/\//i', $image) === 1 ? $image : asset($image);

        foreach ($activeGalleries as $gallery) {
            $galleryDescription = $gallery->description !== null && trim($gallery->description) !== ''
                ? trim($gallery->description)
                : $gallery->getImageAlt();

            if ($gallery->isVideo()) {
                $videoMedia = $gallery->getVideoMedia();

                if ($videoMedia === null) {
                    continue;
                }

                $mediaObjects[] = [
                    '@type' => 'VideoObject',
                    'name' => $gallery->title,
                    'description' => $galleryDescription,
                    'contentUrl' => $videoMedia->getUrl(),
                    'thumbnailUrl' => $gallery->getImageUrl() ?? $fallbackUrl,
                    'uploadDate' => ($gallery->created_at ?? now())->toAtomString(),
                    'contentLocation' => [
                        '@type' => 'Place',
                        'name' => $gallery->getDisplayLocation(),
                    ],
                ];

                continue;
            }

            $galleryMedia = $gallery->getImageMedia();
            $galleryUrl = $galleryMedia?->getUrl();

            if ($galleryUrl === null) {
                continue;
            }

            $mediaObjects[] = [
                '@type' => 'ImageObject',
                'name' => $gallery->title,
                'url' => $galleryUrl,
                'caption' => $gallery->getImageAlt(),
                'description' => $galleryDescription,
                'contentLocation' => [
                    '@type' => 'Place',
                    'name' => $gallery->getDisplayLocation(),
                ],
            ];
        }

        if ($mediaObjects === []) {
            $mediaObjects = [[
                '@type' => 'ImageObject',
                'name' => $title,
                'url' => $fallbackUrl,
                'caption' => $this->getSeoImageAlt(),
                'description' => $description,
            ]];
        }

        $schema = SchemaCollection::initialize()->add(static fn (): array => [
            '@context' => 'https://schema.org',
            '@type' => 'ImageGallery',
            'name' => $title,
            'description' => $description,
            'url' => $canonicalUrl,
            'associatedMedia' => $mediaObjects,
        ]);

        return new SEOData(
            title: $title,
            description: $description,
            author: $author,
            image: $image,
            url: $categoryUrl,
            schema: $schema,
            robots: $robots,
            canonical_url: $canonicalUrl,
        );
    }

    public function getSlugOptions(): SlugOptions
    {
        return SlugOptions::create()
            ->generateSlugsFrom('name')
            ->saveSlugsTo('slug')
            ->preventOverwrite()
            ->doNotGenerateSlugsOnUpdate();
    }

    /**
     * Get the galleries belonging to this category.
     *
     * @return HasMany<Gallery, $this>
     */
    public function galleries(): HasMany
    {
        return $this->hasMany(Gallery::class, 'category_id')
            ->orderBy('sequence')
            ->orderBy('id');
    }

    /**
     * Get the active galleries belonging to this category.
     *
     * @return HasMany<Gallery, $this>
     */
    public function activeGalleries(): HasMany
    {
        return $this->hasMany(Gallery::class, 'category_id')
            ->where('is_active', true)
            ->orderBy('sequence')
            ->orderBy('id');
    }

    public function hasGalleries(bool $fresh = false): bool
    {
        if (! $fresh && array_key_exists('galleries_count', $this->attributes)) {
            return (int) $this->attributes['galleries_count'] > 0;
        }

        if (! $this->exists) {
            return false;
        }

        return $this->galleries()->exists();
    }

    public function canBeDeleted(bool $fresh = false): bool
    {
        return ! $this->hasGalleries($fresh);
    }

    public function getDeleteBlockedReason(bool $fresh = false): ?string
    {
        if ($this->hasGalleries($fresh)) {
            return 'Kategori gallery tidak dapat dihapus karena masih memiliki foto gallery terkait.';
        }

        return null;
    }
}
