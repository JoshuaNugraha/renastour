<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Services\HomeSettingService;
use Illuminate\Database\Seeder;

class HomeHeroSeeder extends Seeder
{
    public function __construct(private readonly HomeSettingService $homeSettingService) {}

    /**
     * Seed the default home hero slides from the static home page idempotently.
     */
    public function run(): void
    {
        $this->homeSettingService->seedDefaultHeroes();
    }
}
