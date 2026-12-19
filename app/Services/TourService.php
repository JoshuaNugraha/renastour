<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Tour;
use Illuminate\Support\Facades\DB;

class TourService
{
    public function __construct(
        private readonly SeoService $seoService,
    ) {}

    /**
     * Create a new tour inside a database transaction.
     *
     * @param  array<string, mixed>  $validatedData
     */
    public function create(array $validatedData): Tour
    {
        $normalizedData = $this->normalizeAttributes($validatedData);

        return DB::transaction(function () use ($normalizedData): Tour {
            $tour = Tour::query()->create($normalizedData);

            $tour->load(['category', 'photos.media']);
            $this->seoService->syncAutomaticForTour($tour);

            return $tour->refresh();
        });
    }

    /**
     * Update an existing tour inside a database transaction.
     *
     * @param  array<string, mixed>  $validatedData
     */
    public function update(Tour $tour, array $validatedData): Tour
    {
        $normalizedData = $this->normalizeAttributes($validatedData, $tour);

        return DB::transaction(function () use ($tour, $normalizedData): Tour {
            $tour->fill($normalizedData);
            $tour->save();

            $tour->load(['category', 'photos.media']);
            $this->seoService->syncAutomaticForTour($tour);

            return $tour->refresh();
        });
    }

    /**
     * Activate or deactivate a tour inside a database transaction.
     */
    public function setActiveStatus(Tour $tour, bool $isActive): Tour
    {
        return DB::transaction(static function () use ($tour, $isActive): Tour {
            $tour->is_active = $isActive;
            $tour->save();

            return $tour->refresh();
        });
    }

    /**
     * Delete a tour only when neither it nor its variants have transactions or blocking promo references.
     */
    public function delete(Tour $tour): bool
    {
        return DB::transaction(static function () use ($tour): bool {
            if (! $tour->canBeDeleted(fresh: true)) {
                return false;
            }

            return (bool) $tour->delete();
        });
    }

    /**
     * @param  array<string, mixed>  $rawData
     * @return array<string, mixed>
     */
    private function normalizeAttributes(array $rawData, ?Tour $existingTour = null): array
    {
        $normalizedData = [
            'category_id' => (int) ($rawData['category_id'] ?? $existingTour?->category_id),
            'code' => strtoupper(trim((string) ($rawData['code'] ?? $existingTour?->code ?? ''))),
            'name' => trim((string) ($rawData['name'] ?? $existingTour?->name ?? '')),
            'place_from' => trim((string) ($rawData['place_from'] ?? $existingTour?->place_from ?? '')),
            'place_to' => trim((string) ($rawData['place_to'] ?? $existingTour?->place_to ?? '')),
            'description' => $this->normalizeNullableString($rawData['description'] ?? null),
            'date_from' => $this->normalizeNullableValue($rawData['date_from'] ?? null),
            'date_to' => $this->normalizeNullableValue($rawData['date_to'] ?? null),
            'day' => $this->normalizeNullableInt($rawData['day'] ?? null),
            'night' => $this->normalizeNullableInt($rawData['night'] ?? null),
            'price_adult' => $this->normalizeNullableFloat($rawData['price_adult'] ?? null),
            'price_child' => $this->normalizeNullableFloat($rawData['price_child'] ?? null),
            'is_active' => (bool) ($rawData['is_active'] ?? $existingTour?->is_active ?? true),
        ];

        $slug = is_string($rawData['slug'] ?? null) ? trim($rawData['slug']) : '';

        if ($slug !== '') {
            $normalizedData['slug'] = $slug;
        }

        return $normalizedData;
    }

    private function normalizeNullableString(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmedValue = trim($value);

        return $trimmedValue === '' ? null : $trimmedValue;
    }

    private function normalizeNullableValue(mixed $value): mixed
    {
        if (is_string($value) && trim($value) === '') {
            return null;
        }

        return $value;
    }

    private function normalizeNullableInt(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        return is_numeric($value) ? (int) $value : null;
    }

    private function normalizeNullableFloat(mixed $value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }

        return is_numeric($value) ? (float) $value : null;
    }
}
