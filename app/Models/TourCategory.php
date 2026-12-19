<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasAuditUsers;
use App\Services\SeoService;
use Database\Factories\TourCategoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use RalphJSmit\Laravel\SEO\Support\HasSEO;
use RalphJSmit\Laravel\SEO\Support\SEOData;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Sluggable\HasSlug;
use Spatie\Sluggable\SlugOptions;

#[Fillable(['name', 'slug'])]
class TourCategory extends Model implements HasMedia
{
    /** @use HasFactory<TourCategoryFactory> */
    use HasAuditUsers, HasFactory, HasSEO, HasSlug, InteractsWithMedia;

    public const string SEO_IMAGE_MEDIA_COLLECTION = 'seo_image';

    protected static function booting(): void
    {
        static::deleting(static function (self $tourCategory): ?bool {
            if (! $tourCategory->canBeDeleted(fresh: true)) {
                return false;
            }

            return null;
        });
    }

    protected static function booted(): void
    {
        static::deleted(static function (self $tourCategory): void {
            $imagePath = $tourCategory->seo()->value('image');
            $tourCategory->seo()->delete();

            if (is_string($imagePath) && $imagePath !== '') {
                DB::afterCommit(static function () use ($imagePath): void {
                    app(SeoService::class)->deleteOrphanedImageIfUnused($imagePath);
                });
            }
        });
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(self::SEO_IMAGE_MEDIA_COLLECTION)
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

    public function getSeoImageMedia(): ?Media
    {
        $media = $this->getFirstMedia(self::SEO_IMAGE_MEDIA_COLLECTION);

        return $media instanceof Media ? $media : null;
    }

    public function getSeoImageAlt(): string
    {
        $media = $this->getSeoImageMedia();
        $customAlt = $media?->getCustomProperty('alt');

        if (is_string($customAlt) && trim($customAlt) !== '') {
            return trim($customAlt);
        }

        return filled($this->seo->title)
            ? (string) $this->seo->title
            : "Paket Tour {$this->name}";
    }

    public function enableTitleSuffix(): bool
    {
        $resolvedTitle = filled($this->seo->title)
            ? (string) $this->seo->title
            : "Paket Tour {$this->name}";

        return app(SeoService::class)->shouldEnableTitleSuffix($resolvedTitle);
    }

    public function getDynamicSEOData(): SEOData
    {
        $seoService = app(SeoService::class);
        $seo = $this->seo;

        $title = filled($seo->title) ? (string) $seo->title : "Paket Tour {$this->name}";
        $description = filled($seo->description)
            ? (string) $seo->description
            : $seoService->defaultDescriptionForCategory($this);
        $author = filled($seo->author) ? (string) $seo->author : SeoService::DEFAULT_AUTHOR;
        $seoImageMedia = $this->getSeoImageMedia();
        $rawImage = $seoImageMedia !== null
            ? ltrim($seoImageMedia->getPathRelativeToRoot(), '/')
            : $seo->image;
        $image = $seoService->resolveImageForTag($rawImage, $seoService->defaultAssetPathForCategory($this));
        $robots = filled($seo->getAttributes()['robots'] ?? null)
            ? (string) $seo->getAttributes()['robots']
            : null;
        $categoryUrl = route('visitor.tours', ['cat' => $this->slug]);
        $canonicalUrl = filled($seo->getAttributes()['canonical_url'] ?? null)
            ? (string) $seo->getAttributes()['canonical_url']
            : $categoryUrl;

        return new SEOData(
            title: $title,
            description: $description,
            author: $author,
            image: $image,
            url: $categoryUrl,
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
     * Get the tours belonging to this category.
     *
     * @return HasMany<Tour, $this>
     */
    public function tours(): HasMany
    {
        return $this->hasMany(Tour::class, 'category_id');
    }

    public function hasTours(bool $fresh = false): bool
    {
        if (! $fresh && array_key_exists('tours_count', $this->attributes)) {
            return (int) $this->attributes['tours_count'] > 0;
        }

        if (! $this->exists) {
            return false;
        }

        return $this->tours()->exists();
    }

    public function canBeDeleted(bool $fresh = false): bool
    {
        return ! $this->hasTours($fresh);
    }

    public function getDeleteBlockedReason(bool $fresh = false): ?string
    {
        if ($this->hasTours($fresh)) {
            return 'Kategori tour tidak dapat dihapus karena masih memiliki tour terkait.';
        }

        return null;
    }
}
