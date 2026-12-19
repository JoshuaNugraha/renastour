<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasAuditUsers;
use Database\Factories\ItineraryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'tour_id',
    'tour_variant_id',
    'day',
    'title',
    'description',
])]
class Itinerary extends Model
{
    /** @use HasFactory<ItineraryFactory> */
    use HasAuditUsers, HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tour_id' => 'integer',
            'tour_variant_id' => 'integer',
            'day' => 'integer',
        ];
    }

    /**
     * Get the tour that owns this itinerary item.
     *
     * @return BelongsTo<Tour, $this>
     */
    public function tour(): BelongsTo
    {
        return $this->belongsTo(Tour::class, 'tour_id');
    }

    /**
     * Get the optional tour variant that owns this itinerary item.
     *
     * @return BelongsTo<TourVariant, $this>
     */
    public function tourVariant(): BelongsTo
    {
        return $this->belongsTo(TourVariant::class, 'tour_variant_id');
    }
}
