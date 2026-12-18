<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Setting;
use App\Services\SettingService;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    /**
     * Seed the application's default site setting record.
     */
    public function run(): void
    {
        if (Setting::query()->exists()) {
            return;
        }

        Setting::query()->create(SettingService::DEFAULT_ATTRIBUTES);
    }
}
