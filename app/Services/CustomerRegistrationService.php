<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use SensitiveParameter;
use Spatie\Permission\Models\Role;

class CustomerRegistrationService
{
    /**
     * @param  array<string, mixed>  $registrationData
     */
    public function register(#[SensitiveParameter] array $registrationData): User
    {
        return DB::transaction(function () use ($registrationData): User {
            Role::findOrCreate(UserRole::Customer->value, 'web');

            /** @var User $customerUser */
            $customerUser = User::query()->create($registrationData);
            $customerUser->assignRole(UserRole::Customer);

            return $customerUser;
        });
    }
}
