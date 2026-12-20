<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Services\GalleryService;
use Illuminate\Database\Seeder;

class GallerySeeder extends Seeder
{
    public function __construct(
        private readonly GalleryService $galleryService,
    ) {}

    /**
     * Seed default gallery items from the static visitor gallery page idempotently.
     */
    public function run(): void
    {
        $this->galleryService->seedDefaultGalleries();
    }
}
