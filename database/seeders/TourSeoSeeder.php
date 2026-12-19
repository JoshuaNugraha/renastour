<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Tour;
use App\Models\TourCategory;
use App\Services\SeoService;
use Illuminate\Database\Seeder;

class TourSeoSeeder extends Seeder
{
    /**
     * Populate laravel-seo records for all existing tour categories and tours idempotently.
     */
    public function run(SeoService $seoService): void
    {
        TourCategory::query()
            ->with(['seo', 'media'])
            ->orderBy('id')
            ->each(static function (TourCategory $tourCategory) use ($seoService): void {
                $seoService->seedMissingForTourCategory($tourCategory);
            });

        Tour::query()
            ->with(['category', 'photos.media', 'seo'])
            ->orderBy('id')
            ->each(static function (Tour $tour) use ($seoService): void {
                $seoService->seedMissingForTour($tour);
            });
    }
}
