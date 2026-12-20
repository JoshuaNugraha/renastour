<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\GalleryMediaType;
use App\Models\Concerns\HasAuditUsers;
use App\Services\SeoService;
use Database\Factories\GalleryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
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
    'category_id',
    'media_type',
    'title',
    'slug',
    'location',
    'alt',
    'description',
    'sequence',
    'is_wide',
    'is_active',
])]
class Gallery extends Model implements HasMedia
{
    /** @use HasFactory<GalleryFactory> */
    use HasAuditUsers, HasFactory, HasSEO, HasSlug, InteractsWithMedia;

    public const string MEDIA_COLLECTION = 'image';

    public const string VIDEO_MEDIA_COLLECTION = 'video';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'media_type' => GalleryMediaType::Image,
        'sequence' => 0,
        'is_wide' => false,
        'is_active' => true,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'category_id' => 'integer',
            'media_type' => GalleryMediaType::class,
            'sequence' => 'integer',
            'is_wide' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::deleted(static function (self $gallery): void {
            $imagePath = $gallery->seo()->value('image');
            $gallery->seo()->delete();

            if (is_string($imagePath) && $imagePath !== '') {
                DB::afterCommit(static function () use ($imagePath): void {
                    app(SeoService::class)->deleteOrphanedImageIfUnused($imagePath);
                });
            }
        });
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(self::MEDIA_COLLECTION)
            ->singleFile()
            ->useDisk('public')
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp']);

        $this->addMediaCollection(self::VIDEO_MEDIA_COLLECTION)
            ->singleFile()
            ->useDisk('public')
            ->acceptsMimeTypes(['video/mp4', 'video/webm', 'video/quicktime']);
    }

    public function getSlugOptions(): SlugOptions
    {
        return SlugOptions::create()
            ->generateSlugsFrom('title')
            ->saveSlugsTo('slug')
            ->preventOverwrite()
            ->doNotGenerateSlugsOnUpdate();
    }

    /**
     * Scope queries to active gallery items.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where($this->qualifyColumn('is_active'), true);
    }

    /**
     * Scope queries to inactive gallery items.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function inactive(Builder $query): void
    {
        $query->where($this->qualifyColumn('is_active'), false);
    }

    /**
     * Get the gallery category that owns this item.
     *
     * @return BelongsTo<GalleryCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(GalleryCategory::class, 'category_id');
    }

    public function isVideo(): bool
    {
        return $this->media_type === GalleryMediaType::Video;
    }

    public function isImage(): bool
    {
        return ! $this->isVideo();
    }

    public function getImageMedia(): ?Media
    {
        $media = $this->getFirstMedia(self::MEDIA_COLLECTION);

        return $media instanceof Media ? $media : null;
    }

    public function getImageUrl(): ?string
    {
        return $this->getImageMedia()?->getUrl();
    }

    public function getVideoMedia(): ?Media
    {
        $media = $this->getFirstMedia(self::VIDEO_MEDIA_COLLECTION);

        return $media instanceof Media ? $media : null;
    }

    public function getVideoUrl(): ?string
    {
        return $this->getVideoMedia()?->getUrl();
    }

    public function getVideoMimeType(): ?string
    {
        return $this->getVideoMedia()?->mime_type;
    }

    public function getImageAlt(): string
    {
        if (trim($this->alt) !== '') {
            return trim($this->alt);
        }

        $media = $this->getImageMedia();
        $customAlt = $media?->getCustomProperty('alt');

        if (is_string($customAlt) && trim($customAlt) !== '') {
            return trim($customAlt);
        }

        return $this->title;
    }

    public function getDisplayLocation(): string
    {
        return $this->category?->name ?? 'Renas Tour';
    }

    public function enableTitleSuffix(): bool
    {
        $resolvedTitle = filled($this->seo?->title) ? (string) $this->seo->title : $this->title;

        return app(SeoService::class)->shouldEnableTitleSuffix($resolvedTitle);
    }

    public function getDynamicSEOData(): SEOData
    {
        $seoService = app(SeoService::class);
        $seo = $this->seo;

        $title = filled($seo?->title) ? (string) $seo->title : $this->title;
        $description = filled($seo?->description)
            ? (string) $seo->description
            : $seoService->defaultDescriptionForGallery($this);
        $author = filled($seo?->author) ? (string) $seo->author : SeoService::DEFAULT_AUTHOR;

        $imageMedia = $this->getImageMedia();
        $rawImage = $imageMedia !== null
            ? ltrim($imageMedia->getPathRelativeToRoot(), '/')
            : $seo?->image;
        $image = $seoService->resolveImageForTag($rawImage, $seoService->defaultAssetPathForGallery($this));

        $robots = filled($seo?->getAttributes()['robots'] ?? null)
            ? (string) $seo->getAttributes()['robots']
            : null;
        $categorySlug = $this->category?->slug;
        $galleryUrl = $categorySlug !== null
            ? route('visitor.gallery', ['cat' => $categorySlug])
            : route('visitor.gallery');
        $canonicalUrl = filled($seo?->getAttributes()['canonical_url'] ?? null)
            ? (string) $seo->getAttributes()['canonical_url']
            : $galleryUrl;

        $imageAlt = $this->getImageAlt();
        $thumbnailUrl = $imageMedia?->getUrl()
            ?? (preg_match('/^https?:\/\//i', $image) === 1 ? $image : asset($image));
        $videoMedia = $this->isVideo() ? $this->getVideoMedia() : null;

        if ($videoMedia !== null) {
            $schema = SchemaCollection::initialize()->add(fn (): array => [
                '@context' => 'https://schema.org',
                '@type' => 'VideoObject',
                'name' => $title,
                'description' => $description,
                'contentUrl' => $videoMedia->getUrl(),
                'thumbnailUrl' => $thumbnailUrl,
                'uploadDate' => ($this->created_at ?? now())->toAtomString(),
                'contentLocation' => [
                    '@type' => 'Place',
                    'name' => $this->getDisplayLocation(),
                ],
            ]);
        } else {
            $schema = SchemaCollection::initialize()->add(fn (): array => [
                '@context' => 'https://schema.org',
                '@type' => 'ImageObject',
                'name' => $title,
                'url' => $thumbnailUrl,
                'caption' => $imageAlt,
                'description' => $description,
                'contentLocation' => [
                    '@type' => 'Place',
                    'name' => $this->getDisplayLocation(),
                ],
            ]);
        }

        return new SEOData(
            title: $title,
            description: $description,
            author: $author,
            image: $image,
            url: $galleryUrl,
            schema: $schema,
            robots: $robots,
            canonical_url: $canonicalUrl,
        );
    }
}
