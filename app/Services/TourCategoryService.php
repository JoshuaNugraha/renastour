<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\TourCategory;
use Illuminate\Support\Facades\DB;

class TourCategoryService
{
    public function __construct(
        private readonly SeoService $seoService,
    ) {}

    /**
     * Create a new tour category inside a database transaction.
     *
     * @param  array<string, mixed>  $validatedData
     */
    public function create(array $validatedData): TourCategory
    {
        $normalizedData = $this->normalizeAttributes($validatedData);
        $seoData = is_array($validatedData['seo'] ?? null) ? $validatedData['seo'] : [];

        return DB::transaction(function () use ($normalizedData, $seoData): TourCategory {
            $tourCategory = TourCategory::query()->create($normalizedData);
            $this->seoService->syncForTourCategory($tourCategory, $seoData, fillMissingDefaults: true);

            return $tourCategory->refresh();
        });
    }

    /**
     * Update an existing tour category inside a database transaction.
     *
     * @param  array<string, mixed>  $validatedData
     */
    public function update(TourCategory $tourCategory, array $validatedData): TourCategory
    {
        $normalizedData = $this->normalizeAttributes($validatedData);
        $hasSeoData = is_array($validatedData['seo'] ?? null);
        $seoData = $hasSeoData ? $validatedData['seo'] : [];

        return DB::transaction(function () use ($tourCategory, $normalizedData, $hasSeoData, $seoData): TourCategory {
            $tourCategory->fill($normalizedData);
            $tourCategory->save();

            if ($hasSeoData) {
                $this->seoService->syncForTourCategory($tourCategory, $seoData, fillMissingDefaults: false);
            }

            return $tourCategory->refresh();
        });
    }

    /**
     * Delete a tour category when it has no associated tours.
     */
    public function delete(TourCategory $tourCategory): bool
    {
        return DB::transaction(static function () use ($tourCategory): bool {
            if (! $tourCategory->canBeDeleted(fresh: true)) {
                return false;
            }

            return (bool) $tourCategory->delete();
        });
    }

    /**
     * @param  array<string, mixed>  $rawData
     * @return array{name: string, slug?: string}
     */
    private function normalizeAttributes(array $rawData): array
    {
        $normalizedData = [
            'name' => trim((string) ($rawData['name'] ?? '')),
        ];

        $slug = is_string($rawData['slug'] ?? null) ? trim($rawData['slug']) : '';

        if ($slug !== '') {
            $normalizedData['slug'] = $slug;
        }

        return $normalizedData;
    }
}
