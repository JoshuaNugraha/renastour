<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasAuditUsers;
use Database\Factories\TourVariantFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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
])]
class TourVariant extends Model
{
    /** @use HasFactory<TourVariantFactory> */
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
            'date_from' => 'date',
            'date_to' => 'date',
            'day' => 'integer',
            'night' => 'integer',
            'price_adult' => 'decimal:2',
            'price_child' => 'decimal:2',
            'quota' => 'integer',
        ];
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
}
