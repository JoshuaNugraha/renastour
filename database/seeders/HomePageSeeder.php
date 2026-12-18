<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Services\HomeSettingService;
use Illuminate\Database\Seeder;

class HomePageSeeder extends Seeder
{
    public function __construct(private readonly HomeSettingService $homeSettingService) {}

    /**
     * Seed all default home page sections idempotently.
     */
    public function run(): void
    {
        $this->call([
            HomeHeroSeeder::class,
            HomeEduBandSeeder::class,
            HomeTestimonySeeder::class,
        ]);

        $this->homeSettingService->seedDefaultPortalCategories();
    }
}
