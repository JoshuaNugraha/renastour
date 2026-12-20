<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Services\CompanyProfileSettingService;
use Illuminate\Database\Seeder;

class CompanyProfilePageSeeder extends Seeder
{
    public function __construct(private readonly CompanyProfileSettingService $companyProfileSettingService) {}

    /**
     * Seed all default company profile sections idempotently without overwriting existing edits.
     */
    public function run(): void
    {
        $this->companyProfileSettingService->seedDefaultCompanyProfilePage();
    }
}
