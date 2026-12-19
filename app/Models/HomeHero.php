<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasAuditUsers;
use App\Services\SeoService;
use Database\Factories\HomeHeroFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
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

#[Fillable([
    'page_id',
    'sequence',
    'kicker',
    'title',
    'caption',
    'image_alt',
    'primary_button_label',
    'primary_button_url',
    'secondary_button_label',
    'secondary_button_url',
])]
class HomeHero extends Model implements HasMedia
{
    /** @use HasFactory<HomeHeroFactory> */
    use HasAuditUsers, HasFactory, HasSEO, InteractsWithMedia;

    public const string MEDIA_COLLECTION = 'hero_image';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'page_id' => 'integer',
            'sequence' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saved(static function (self $homeHero): void {
            app(SeoService::class)->syncAutomaticForHomeHero($homeHero);
        });

        static::deleted(static function (self $homeHero): void {
            $imagePath = $homeHero->seo()->value('image');
            $homeHero->seo()->delete();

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
    }

    /**
     * Get the page that owns this hero slide.
     *
     * @return BelongsTo<Page, $this>
     */
    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class, 'page_id');
    }

    public function getHeroMedia(): ?Media
    {
        $media = $this->getFirstMedia(self::MEDIA_COLLECTION);

        return $media instanceof Media ? $media : null;
    }

    public function getImageUrl(): ?string
    {
        return $this->getHeroMedia()?->getUrl();
    }

    public function getImageAlt(): string
    {
        if ($this->image_alt !== null && trim($this->image_alt) !== '') {
            return trim($this->image_alt);
        }

        $media = $this->getHeroMedia();
        $customAlt = $media?->getCustomProperty('alt');

        if (is_string($customAlt) && trim($customAlt) !== '') {
            return trim($customAlt);
        }

        return $this->title;
    }

    public function enableTitleSuffix(): bool
    {
        $resolvedTitle = filled($this->seo->title) ? (string) $this->seo->title : $this->title;

        return app(SeoService::class)->shouldEnableTitleSuffix($resolvedTitle);
    }

    public function getDynamicSEOData(): SEOData
    {
        $seoService = app(SeoService::class);
        $seo = $this->seo;

        $title = filled($seo->title) ? (string) $seo->title : $this->title;
        $description = filled($seo->description)
            ? (string) $seo->description
            : $seoService->defaultDescriptionForHomeHero($this);
        $author = filled($seo->author) ? (string) $seo->author : SeoService::DEFAULT_AUTHOR;

        $heroMedia = $this->getHeroMedia();
        $rawImage = $heroMedia !== null
            ? ltrim($heroMedia->getPathRelativeToRoot(), '/')
            : $seo->image;
        $fallbackAsset = (string) config('seo.image.fallback', 'assets/images/singapore-hero.jpg');
        $image = $seoService->resolveImageForTag($rawImage, $fallbackAsset);

        $robots = filled($seo->getAttributes()['robots'] ?? null)
            ? (string) $seo->getAttributes()['robots']
            : null;
        $homeUrl = route('visitor.home');
        $canonicalUrl = filled($seo->getAttributes()['canonical_url'] ?? null)
            ? (string) $seo->getAttributes()['canonical_url']
            : $homeUrl;

        $imageAlt = $this->getImageAlt();
        $imageObjectUrl = $heroMedia?->getUrl()
            ?? (preg_match('/^https?:\/\//i', $image) === 1 ? $image : asset($image));

        $schema = SchemaCollection::initialize()->add(static fn (): array => [
            '@context' => 'https://schema.org',
            '@type' => 'WebPage',
            'name' => $title,
            'description' => $description,
            'url' => $canonicalUrl,
            'primaryImageOfPage' => [
                '@type' => 'ImageObject',
                'url' => $imageObjectUrl,
                'caption' => $imageAlt,
                'description' => $imageAlt,
            ],
        ]);

        return new SEOData(
            title: $title,
            description: $description,
            author: $author,
            image: $image,
            url: $homeUrl,
            schema: $schema,
            robots: $robots,
            canonical_url: $canonicalUrl,
        );
    }
}
