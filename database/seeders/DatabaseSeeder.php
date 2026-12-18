<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\UserRole;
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
        ]);

        $superAdmin = User::firstOrCreate(
            ['email' => (string) config('app.super_admin.email')],
            [
                'name' => (string) config('app.super_admin.name'),
                'password' => (string) config('app.super_admin.password'),
            ],
        );

        if ($superAdmin->email_verified_at === null) {
            $superAdmin->forceFill(['email_verified_at' => now()])->save();
        }

        $superAdmin->assignRole(UserRole::SuperAdmin);
    }
}
