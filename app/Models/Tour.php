<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasAuditUsers;
use App\Services\SeoService;
use App\Services\TourPhotoService;
use Database\Factories\TourFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;
use RalphJSmit\Laravel\SEO\SchemaCollection;
use RalphJSmit\Laravel\SEO\Support\HasSEO;
use RalphJSmit\Laravel\SEO\Support\SEOData;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Sluggable\HasSlug;
use Spatie\Sluggable\SlugOptions;

#[Fillable([
    'category_id',
    'name',
    'slug',
    'code',
    'place_from',
    'place_to',
    'description',
    'date_from',
    'date_to',
    'day',
    'night',
    'price_adult',
    'price_child',
    'is_active',
])]
class Tour extends Model
{
    /** @use HasFactory<TourFactory> */
    use HasAuditUsers, HasFactory, HasSEO, HasSlug;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_active' => true,
    ];

    public function getPrimaryPhoto(): ?TourPhoto
    {
        if ($this->relationLoaded('photos')) {
            $firstPhoto = $this->photos->first();

            return $firstPhoto instanceof TourPhoto ? $firstPhoto : null;
        }

        if ($this->relationLoaded('primaryPhoto')) {
            $primaryPhoto = $this->getRelation('primaryPhoto');

            return $primaryPhoto instanceof TourPhoto ? $primaryPhoto : null;
        }

        $firstPhoto = $this->photos()->with('media')->first();

        return $firstPhoto instanceof TourPhoto ? $firstPhoto : null;
    }

    public function getPrimaryPhotoMedia(): ?Media
    {
        return $this->getPrimaryPhoto()?->getPhotoMedia();
    }

    protected static function booted(): void
    {
        static::deleting(static function (self $tour): ?bool {
            if (! $tour->canBeDeleted(fresh: true)) {
                return false;
            }

            $tour->photos()->with('media')->get()->each(static function (TourPhoto $tourPhoto): void {
                $tourPhoto->delete();
            });

            return null;
        });

        static::deleted(static function (self $tour): void {
            $imagePath = $tour->seo()->value('image');
            $tour->seo()->delete();

            if (is_string($imagePath) && $imagePath !== '') {
                DB::afterCommit(static function () use ($imagePath): void {
                    app(SeoService::class)->deleteOrphanedImageIfUnused($imagePath);
                });
            }
        });
    }

    public function enableTitleSuffix(): bool
    {
        $resolvedTitle = filled($this->seo->title) ? (string) $this->seo->title : $this->name;

        return app(SeoService::class)->shouldEnableTitleSuffix($resolvedTitle);
    }

    public function getPrimaryPhotoAlt(): string
    {
        $primaryPhoto = $this->getPrimaryPhoto();

        if ($primaryPhoto !== null) {
            return $primaryPhoto->getImageAlt($this->name);
        }

        return $this->name;
    }

    public function getDynamicSEOData(): SEOData
    {
        $seoService = app(SeoService::class);
        $tourPhotoService = app(TourPhotoService::class);
        $seo = $this->seo;

        $title = filled($seo->title) ? (string) $seo->title : $this->name;
        $description = filled($seo->description)
            ? (string) $seo->description
            : $seoService->defaultDescriptionForTour($this);
        $author = filled($seo->author) ? (string) $seo->author : SeoService::DEFAULT_AUTHOR;

        $primaryPhoto = $this->getPrimaryPhotoMedia();
        $rawImage = $primaryPhoto !== null
            ? ltrim($primaryPhoto->getPathRelativeToRoot(), '/')
            : $seo->image;
        $image = $seoService->resolveImageForTag($rawImage, $seoService->defaultAssetPathForTour($this));

        $robots = filled($seo->getAttributes()['robots'] ?? null)
            ? (string) $seo->getAttributes()['robots']
            : null;
        $tourUrl = route('visitor.tour-detail.show', ['tourSlug' => $this->slug]);
        $canonicalUrl = filled($seo->getAttributes()['canonical_url'] ?? null)
            ? (string) $seo->getAttributes()['canonical_url']
            : $tourUrl;

        $photoPayloads = $tourPhotoService->getTourPhotosPayload($this);
        $imageObjects = array_map(
            static fn (array $photo): array => [
                '@type' => 'ImageObject',
                'url' => $photo['url'],
                'caption' => $photo['alt'],
                'description' => $photo['alt'],
            ],
            $photoPayloads,
        );

        if ($imageObjects === []) {
            $fallbackUrl = preg_match('/^https?:\/\//i', $image) === 1 ? $image : asset($image);
            $imageObjects = [[
                '@type' => 'ImageObject',
                'url' => $fallbackUrl,
                'caption' => $this->name,
                'description' => $this->name,
            ]];
        }

        $schema = SchemaCollection::initialize()->add(fn (): array => [
            '@context' => 'https://schema.org',
            '@type' => 'TouristTrip',
            'name' => $this->name,
            'description' => $description,
            'url' => $canonicalUrl,
            'touristType' => $this->category?->name ?? 'Leisure',
            'image' => $imageObjects,
        ]);

        return new SEOData(
            title: $title,
            description: $description,
            author: $author,
            image: $image,
            url: $tourUrl,
            schema: $schema,
            robots: $robots,
            canonical_url: $canonicalUrl,
        );
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'category_id' => 'integer',
            'date_from' => 'date',
            'date_to' => 'date',
            'day' => 'integer',
            'night' => 'integer',
            'price_adult' => 'decimal:2',
            'price_child' => 'decimal:2',
            'is_active' => 'boolean',
        ];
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
     * Scope queries to active tours.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where($this->qualifyColumn('is_active'), true);
    }

    /**
     * Scope queries to inactive tours.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function inactive(Builder $query): void
    {
        $query->where($this->qualifyColumn('is_active'), false);
    }

    /**
     * Attach invoice transaction and promo usage counts without N+1 queries.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withUsageCounts(Builder $query): void
    {
        if ($query->getQuery()->columns === null) {
            $query->select($this->qualifyColumn('*'));
        }

        $query->addSelect([
            'transactions_count' => DB::table('invoices')
                ->selectRaw('count(*)')
                ->where(static function (QueryBuilder $subQuery): void {
                    $subQuery
                        ->whereColumn('invoices.tour_id', 'tours.id')
                        ->orWhereExists(static function (QueryBuilder $variantQuery): void {
                            $variantQuery
                                ->selectRaw('1')
                                ->from('tour_variants')
                                ->whereColumn('tour_variants.id', 'invoices.tour_variant_id')
                                ->whereColumn('tour_variants.tour_id', 'tours.id');
                        });
                }),
            'promos_count' => DB::table('promos')
                ->selectRaw('count(*)')
                ->where(static function (QueryBuilder $subQuery): void {
                    $subQuery
                        ->whereColumn('promos.tour_id', 'tours.id')
                        ->orWhereExists(static function (QueryBuilder $variantQuery): void {
                            $variantQuery
                                ->selectRaw('1')
                                ->from('tour_variants')
                                ->whereColumn('tour_variants.id', 'promos.tour_variant_id')
                                ->whereColumn('tour_variants.tour_id', 'tours.id');
                        });
                }),
        ]);
    }

    /**
     * Get the category that owns this tour.
     *
     * @return BelongsTo<TourCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(TourCategory::class, 'category_id');
    }

    /**
     * Get the departure variants belonging to this tour.
     *
     * @return HasMany<TourVariant, $this>
     */
    public function variants(): HasMany
    {
        return $this->hasMany(TourVariant::class, 'tour_id');
    }

    /**
     * Get the daily itinerary items belonging to this tour.
     *
     * @return HasMany<Itinerary, $this>
     */
    public function itineraries(): HasMany
    {
        return $this->hasMany(Itinerary::class, 'tour_id');
    }

    /**
     * Get the ordered photos belonging to this tour.
     *
     * @return HasMany<TourPhoto, $this>
     */
    public function photos(): HasMany
    {
        return $this->hasMany(TourPhoto::class, 'tour_id')
            ->orderBy('sequence')
            ->orderBy('id');
    }

    /**
     * Get the primary (first ordered) photo belonging to this tour.
     *
     * @return HasOne<TourPhoto, $this>
     */
    public function primaryPhoto(): HasOne
    {
        return $this->hasOne(TourPhoto::class, 'tour_id')->ofMany([
            'sequence' => 'min',
            'id' => 'min',
        ]);
    }

    public function hasTransactions(bool $fresh = false): bool
    {
        if (! $fresh && array_key_exists('transactions_count', $this->attributes)) {
            return (int) $this->attributes['transactions_count'] > 0;
        }

        if (! $this->exists) {
            return false;
        }

        $tourId = $this->getKey();

        return DB::table('invoices')
            ->where(static function (QueryBuilder $query) use ($tourId): void {
                $query
                    ->where('tour_id', $tourId)
                    ->orWhereExists(static function (QueryBuilder $variantQuery) use ($tourId): void {
                        $variantQuery
                            ->selectRaw('1')
                            ->from('tour_variants')
                            ->whereColumn('tour_variants.id', 'invoices.tour_variant_id')
                            ->where('tour_variants.tour_id', $tourId);
                    });
            })
            ->exists();
    }

    public function hasPromos(bool $fresh = false): bool
    {
        if (! $fresh && array_key_exists('promos_count', $this->attributes)) {
            return (int) $this->attributes['promos_count'] > 0;
        }

        if (! $this->exists) {
            return false;
        }

        $tourId = $this->getKey();

        return DB::table('promos')
            ->where(static function (QueryBuilder $query) use ($tourId): void {
                $query
                    ->where('tour_id', $tourId)
                    ->orWhereExists(static function (QueryBuilder $variantQuery) use ($tourId): void {
                        $variantQuery
                            ->selectRaw('1')
                            ->from('tour_variants')
                            ->whereColumn('tour_variants.id', 'promos.tour_variant_id')
                            ->where('tour_variants.tour_id', $tourId);
                    });
            })
            ->exists();
    }

    public function canBeDeleted(bool $fresh = false): bool
    {
        return ! $this->hasTransactions($fresh) && ! $this->hasPromos($fresh);
    }

    public function getDeleteBlockedReason(bool $fresh = false): ?string
    {
        if ($this->hasTransactions($fresh)) {
            return 'Tour ini sudah memiliki transaksi sehingga tidak dapat dihapus. Silakan nonaktifkan tour ini.';
        }

        if ($this->hasPromos($fresh)) {
            return 'Tour ini masih terhubung dengan promo sehingga tidak dapat dihapus. Silakan nonaktifkan tour ini.';
        }

        return null;
    }
}
