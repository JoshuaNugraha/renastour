<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\DB;
use SensitiveParameter;
use Spatie\Permission\Models\Role;

class UserService
{
    public const int PASSWORD_MIN_LENGTH = 8;

    public const int PASSWORD_MAX_LENGTH = 16;

    public const int GENERATED_PASSWORD_LENGTH = 12;

    private const string UPPERCASE_CHARS = 'ABCDEFGHJKLMNPQRSTUVWXYZ';

    private const string LOWERCASE_CHARS = 'abcdefghijkmnopqrstuvwxyz';

    private const string NUMBER_CHARS = '23456789';

    public function generatePassword(int $length = self::GENERATED_PASSWORD_LENGTH): string
    {
        $targetLength = max(self::PASSWORD_MIN_LENGTH, min(self::PASSWORD_MAX_LENGTH, $length));

        $characters = [
            $this->pickRandomCharacter(self::UPPERCASE_CHARS),
            $this->pickRandomCharacter(self::UPPERCASE_CHARS),
            $this->pickRandomCharacter(self::LOWERCASE_CHARS),
            $this->pickRandomCharacter(self::LOWERCASE_CHARS),
            $this->pickRandomCharacter(self::NUMBER_CHARS),
            $this->pickRandomCharacter(self::NUMBER_CHARS),
        ];

        $allCharacters = self::UPPERCASE_CHARS.self::LOWERCASE_CHARS.self::NUMBER_CHARS;

        while (count($characters) < $targetLength) {
            $characters[] = $this->pickRandomCharacter($allCharacters);
        }

        for ($index = count($characters) - 1; $index > 0; $index--) {
            $swapIndex = random_int(0, $index);
            [$characters[$index], $characters[$swapIndex]] = [$characters[$swapIndex], $characters[$index]];
        }

        return implode('', $characters);
    }

    /**
     * @param  array<string, mixed>  $userData
     */
    public function create(#[SensitiveParameter] array $userData): User
    {
        return DB::transaction(function () use ($userData): User {
            $userRole = $this->resolveRole($userData['role'] ?? null);
            $isEmailVerified = (bool) ($userData['is_email_verified'] ?? false);

            /** @var User $createdUser */
            $createdUser = User::query()->create([
                'name' => $userData['name'],
                'email' => $userData['email'],
                'password' => $userData['password'],
            ]);

            if ($isEmailVerified) {
                $createdUser->markEmailAsVerified();
            }

            if ($userRole !== null) {
                Role::findOrCreate($userRole->value, 'web');
                $createdUser->syncRoles([$userRole]);
            }

            return $createdUser;
        });
    }

    /**
     * @param  array<string, mixed>  $userData
     */
    public function update(User $targetUser, #[SensitiveParameter] array $userData): User
    {
        return DB::transaction(function () use ($targetUser, $userData): User {
            $attributes = [
                'name' => $userData['name'],
                'email' => $userData['email'],
            ];

            if (filled($userData['password'] ?? null)) {
                $attributes['password'] = $userData['password'];
            }

            $targetUser->update($attributes);

            if (array_key_exists('role', $userData)) {
                $userRole = $this->resolveRole($userData['role']);

                if ($userRole !== null) {
                    Role::findOrCreate($userRole->value, 'web');
                    $targetUser->syncRoles([$userRole]);
                }
            }

            if (array_key_exists('is_email_verified', $userData)) {
                $shouldBeVerified = (bool) $userData['is_email_verified'];

                if ($shouldBeVerified && ! $targetUser->hasVerifiedEmail()) {
                    $this->verifyEmail($targetUser);
                } elseif (! $shouldBeVerified && $targetUser->hasVerifiedEmail()) {
                    $targetUser->forceFill(['email_verified_at' => null])->save();
                }
            }

            return $targetUser->refresh();
        });
    }

    /**
     * @param  array<string, mixed>  $profileData
     */
    public function updateProfile(User $user, #[SensitiveParameter] array $profileData): User
    {
        return DB::transaction(function () use ($user, $profileData): User {
            $attributes = [
                'name' => $profileData['name'],
            ];

            if (filled($profileData['password'] ?? null)) {
                $attributes['password'] = $profileData['password'];
            }

            $user->update($attributes);

            return $user->refresh();
        });
    }

    public function verifyEmail(User $targetUser): bool
    {
        if ($targetUser->hasVerifiedEmail()) {
            return false;
        }

        $targetUser->markEmailAsVerified();
        event(new Verified($targetUser));

        return true;
    }

    public function delete(User $targetUser, ?User $actor = null): bool
    {
        if ($actor !== null && $actor->getKey() === $targetUser->getKey()) {
            return false;
        }

        return (bool) DB::transaction(static fn (): ?bool => $targetUser->delete());
    }

    private function resolveRole(mixed $roleValue): ?UserRole
    {
        if ($roleValue instanceof UserRole) {
            return $roleValue;
        }

        if (is_string($roleValue) && $roleValue !== '') {
            return UserRole::from($roleValue);
        }

        return null;
    }

    private function pickRandomCharacter(string $characterPool): string
    {
        return $characterPool[random_int(0, strlen($characterPool) - 1)];
    }
}
