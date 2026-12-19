<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasAuditUsers;
use Database\Factories\TourVariantFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

#[Fillable([
    'tour_id',
    'code',
    'date_from',
    'date_to',
    'day',
    'night',
    'price_adult',
    'price_child',
    'quota',
    'is_active',
])]
class TourVariant extends Model
{
    /** @use HasFactory<TourVariantFactory> */
    use HasAuditUsers, HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_active' => true,
    ];

    protected static function booted(): void
    {
        static::deleting(static fn (self $tourVariant): bool => $tourVariant->canBeDeleted(fresh: true));
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tour_id' => 'integer',
            'date_from' => 'date',
            'date_to' => 'date',
            'day' => 'integer',
            'night' => 'integer',
            'price_adult' => 'decimal:2',
            'price_child' => 'decimal:2',
            'quota' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Scope queries to active tour variants.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where($this->qualifyColumn('is_active'), true);
    }

    /**
     * Scope queries to inactive tour variants.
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
                ->whereColumn('invoices.tour_variant_id', 'tour_variants.id'),
            'promos_count' => DB::table('promos')
                ->selectRaw('count(*)')
                ->whereColumn('promos.tour_variant_id', 'tour_variants.id'),
        ]);
    }

    /**
     * Get the tour that owns this variant.
     *
     * @return BelongsTo<Tour, $this>
     */
    public function tour(): BelongsTo
    {
        return $this->belongsTo(Tour::class, 'tour_id');
    }

    /**
     * Get the variant-specific itinerary items belonging to this departure variant.
     *
     * @return HasMany<Itinerary, $this>
     */
    public function itineraries(): HasMany
    {
        return $this->hasMany(Itinerary::class, 'tour_variant_id');
    }

    public function hasTransactions(bool $fresh = false): bool
    {
        if (! $fresh && array_key_exists('transactions_count', $this->attributes)) {
            return (int) $this->attributes['transactions_count'] > 0;
        }

        if (! $this->exists) {
            return false;
        }

        return DB::table('invoices')
            ->where('tour_variant_id', $this->getKey())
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

        return DB::table('promos')
            ->where('tour_variant_id', $this->getKey())
            ->exists();
    }

    public function canBeDeleted(bool $fresh = false): bool
    {
        return ! $this->hasTransactions($fresh) && ! $this->hasPromos($fresh);
    }

    public function getDeleteBlockedReason(bool $fresh = false): ?string
    {
        if ($this->hasTransactions($fresh)) {
            return 'Varian tour ini sudah memiliki transaksi sehingga tidak dapat dihapus. Silakan nonaktifkan varian ini.';
        }

        if ($this->hasPromos($fresh)) {
            return 'Varian tour ini masih terhubung dengan promo sehingga tidak dapat dihapus. Silakan nonaktifkan varian ini.';
        }

        return null;
    }
}
