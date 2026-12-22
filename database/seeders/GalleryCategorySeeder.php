<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Services\GalleryCategoryService;
use Illuminate\Database\Seeder;

class GalleryCategorySeeder extends Seeder
{
    public function __construct(
        private readonly GalleryCategoryService $galleryCategoryService,
    ) {}

    /**
     * Seed gallery categories from categorized media folders with Spatie Media cover images and Laravel SEO idempotently.
     */
    public function run(): void
    {
        $this->galleryCategoryService->seedDefaultCategories();
    }
}
