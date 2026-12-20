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
     * Seed default gallery categories from the static visitor gallery page idempotently.
     */
    public function run(): void
    {
        $this->galleryCategoryService->seedDefaultCategories();
    }
}
