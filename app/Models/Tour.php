<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasAuditUsers;
use Database\Factories\TourFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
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
    'has_variants',
])]
class Tour extends Model
{
    /** @use HasFactory<TourFactory> */
    use HasAuditUsers, HasFactory, HasSlug;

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
            'has_variants' => 'boolean',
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
}
