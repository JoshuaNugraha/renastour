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
     * Seed gallery photos and videos from categorized media folders with Spatie Media and Laravel SEO idempotently.
     */
    public function run(): void
    {
        $this->galleryService->seedDefaultGalleries();
    }
}
