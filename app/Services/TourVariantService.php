<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Tour;
use App\Models\TourVariant;
use Illuminate\Support\Facades\DB;

class TourVariantService
{
    /**
     * Create a new departure variant for the given tour inside a database transaction.
     *
     * @param  array<string, mixed>  $validatedData
     */
    public function create(Tour $tour, array $validatedData): TourVariant
    {
        $normalizedData = $this->normalizeAttributes($validatedData);

        return DB::transaction(static function () use ($tour, $normalizedData): TourVariant {
            /** @var TourVariant $tourVariant */
            $tourVariant = $tour->variants()->create($normalizedData);

            return $tourVariant;
        });
    }

    /**
     * Update an existing departure variant inside a database transaction.
     *
     * @param  array<string, mixed>  $validatedData
     */
    public function update(TourVariant $tourVariant, array $validatedData): TourVariant
    {
        $normalizedData = $this->normalizeAttributes($validatedData, $tourVariant);

        return DB::transaction(static function () use ($tourVariant, $normalizedData): TourVariant {
            $tourVariant->fill($normalizedData);
            $tourVariant->save();

            return $tourVariant->refresh();
        });
    }

    /**
     * Activate or deactivate a departure variant inside a database transaction.
     */
    public function setActiveStatus(TourVariant $tourVariant, bool $isActive): TourVariant
    {
        return DB::transaction(static function () use ($tourVariant, $isActive): TourVariant {
            $tourVariant->is_active = $isActive;
            $tourVariant->save();

            return $tourVariant->refresh();
        });
    }

    /**
     * Delete a departure variant only when it has no transactions or blocking promo references.
     */
    public function delete(TourVariant $tourVariant): bool
    {
        return DB::transaction(static function () use ($tourVariant): bool {
            if (! $tourVariant->canBeDeleted(fresh: true)) {
                return false;
            }

            return (bool) $tourVariant->delete();
        });
    }

    /**
     * @param  array<string, mixed>  $rawData
     * @return array<string, mixed>
     */
    private function normalizeAttributes(array $rawData, ?TourVariant $existingVariant = null): array
    {
        $rawQuota = $rawData['quota'] ?? null;
        $quota = ($rawQuota === null || $rawQuota === '') ? null : (int) $rawQuota;

        $rawPriceChild = $rawData['price_child'] ?? null;
        $priceChild = ($rawPriceChild === null || $rawPriceChild === '') ? 0.0 : (float) $rawPriceChild;

        return [
            'code' => strtoupper(trim((string) ($rawData['code'] ?? $existingVariant?->code ?? ''))),
            'date_from' => $rawData['date_from'] ?? $existingVariant?->date_from,
            'date_to' => $rawData['date_to'] ?? $existingVariant?->date_to,
            'day' => (int) ($rawData['day'] ?? $existingVariant?->day ?? 1),
            'night' => (int) ($rawData['night'] ?? $existingVariant?->night ?? 0),
            'price_adult' => (float) ($rawData['price_adult'] ?? $existingVariant?->price_adult ?? 0),
            'price_child' => $priceChild,
            'quota' => $quota,
            'is_active' => (bool) ($rawData['is_active'] ?? $existingVariant?->is_active ?? true),
        ];
    }
}
