<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\TourCategory;
use Illuminate\Database\Seeder;

class TourCategorySeeder extends Seeder
{
    /**
     * Default destination tour categories.
     *
     * @var list<array{name: string, slug: string}>
     */
    public const array DEFAULT_CATEGORIES = [
        ['name' => 'Singapore', 'slug' => 'singapore'],
        ['name' => 'Thailand', 'slug' => 'thailand'],
        ['name' => 'Vietnam', 'slug' => 'vietnam'],
    ];

    /**
     * Seed the application's default tour categories idempotently.
     */
    public function run(): void
    {
        foreach (self::DEFAULT_CATEGORIES as $categoryData) {
            TourCategory::query()->firstOrCreate(
                ['slug' => $categoryData['slug']],
                ['name' => $categoryData['name']],
            );
        }
    }
}
