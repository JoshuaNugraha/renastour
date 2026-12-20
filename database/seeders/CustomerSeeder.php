<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class CustomerSeeder extends Seeder
{
    /**
     * Seed a default customer account with the customer role.
     */
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Role::findOrCreate(UserRole::Customer->value, 'web');

        $customerUser = User::query()->firstOrCreate(
            ['email' => 'customer@renastour.com'],
            [
                'name' => 'Customer Demo',
                'password' => 'password',
                'email_verified_at' => now(),
            ],
        );

        if (! $customerUser->hasRole(UserRole::Customer)) {
            $customerUser->assignRole(UserRole::Customer);
        }
    }
}
