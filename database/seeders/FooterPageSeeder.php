<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Services\FooterSettingService;
use Illuminate\Database\Seeder;

class FooterPageSeeder extends Seeder
{
    public function __construct(private readonly FooterSettingService $footerSettingService) {}

    /**
     * Seed all default footer sections idempotently without overwriting existing edits.
     */
    public function run(): void
    {
        $this->footerSettingService->seedDefaultFooterPage();
    }
}
