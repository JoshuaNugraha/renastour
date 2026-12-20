<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            CustomerSeeder::class,
            SettingSeeder::class,
            TourCategorySeeder::class,
            TourSeeder::class,
            TourVariantSeeder::class,
            ItinerarySeeder::class,
            TourPhotoSeeder::class,
            TourSeoSeeder::class,
            GalleryCategorySeeder::class,
            GallerySeeder::class,
            HomePageSeeder::class,
            FooterPageSeeder::class,
            CompanyProfilePageSeeder::class,
        ]);

        User::factory()->superAdmin()->create([
            'name' => 'Super Admin',
            'email' => 'test@example.com',
        ]);
    }
}
