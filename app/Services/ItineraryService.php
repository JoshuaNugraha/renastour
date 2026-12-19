<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Itinerary;
use App\Models\Tour;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ItineraryService
{
    /**
     * Create a new itinerary item for the given tour inside a database transaction.
     *
     * @param  array<string, mixed>  $validatedData
     */
    public function create(Tour $tour, array $validatedData): Itinerary
    {
        $normalizedData = $this->normalizeAttributes($tour, $validatedData);

        return DB::transaction(static function () use ($tour, $normalizedData): Itinerary {
            /** @var Itinerary $itinerary */
            $itinerary = $tour->itineraries()->create($normalizedData);

            return $itinerary;
        });
    }

    /**
     * Update an existing itinerary item inside a database transaction.
     *
     * @param  array<string, mixed>  $validatedData
     */
    public function update(Itinerary $itinerary, array $validatedData): Itinerary
    {
        $tour = $itinerary->tour;

        if (! $tour instanceof Tour) {
            throw new InvalidArgumentException('Itinerary must belong to an existing Tour.');
        }

        $normalizedData = $this->normalizeAttributes($tour, $validatedData, $itinerary);

        return DB::transaction(static function () use ($itinerary, $normalizedData): Itinerary {
            $itinerary->fill($normalizedData);
            $itinerary->save();

            return $itinerary->refresh();
        });
    }

    /**
     * Delete an itinerary item inside a database transaction.
     */
    public function delete(Itinerary $itinerary): bool
    {
        return DB::transaction(static fn (): bool => (bool) $itinerary->delete());
    }

    /**
     * @param  array<string, mixed>  $rawData
     * @return array{tour_variant_id: ?int, day: int, title: string, description: ?string}
     */
    private function normalizeAttributes(Tour $tour, array $rawData, ?Itinerary $existingItinerary = null): array
    {
        $rawVariantId = array_key_exists('tour_variant_id', $rawData)
            ? $rawData['tour_variant_id']
            : $existingItinerary?->tour_variant_id;
        $tourVariantId = ($rawVariantId === null || $rawVariantId === '') ? null : (int) $rawVariantId;

        if ($tourVariantId !== null) {
            $belongsToTour = $tour->variants()
                ->whereKey($tourVariantId)
                ->exists();

            if (! $belongsToTour) {
                throw new InvalidArgumentException('Selected tour variant does not belong to this tour.');
            }
        }

        $day = max(1, (int) ($rawData['day'] ?? $existingItinerary?->day ?? 1));
        $title = trim((string) ($rawData['title'] ?? $existingItinerary?->title ?? ''));
        $rawDescription = array_key_exists('description', $rawData)
            ? $rawData['description']
            : $existingItinerary?->description;
        $description = is_string($rawDescription) && trim($rawDescription) !== ''
            ? trim($rawDescription)
            : null;

        return [
            'tour_variant_id' => $tourVariantId,
            'day' => $day,
            'title' => $title,
            'description' => $description,
        ];
    }
}
