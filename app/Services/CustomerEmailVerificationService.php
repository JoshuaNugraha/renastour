<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;
use Illuminate\Auth\Events\Verified;

class CustomerEmailVerificationService
{
    public function verify(int $userId, string $emailHash): bool
    {
        $customerUser = User::query()->find($userId);

        if (! $customerUser instanceof User || ! $customerUser->isCustomer()) {
            return false;
        }

        if (! hash_equals(sha1($customerUser->getEmailForVerification()), $emailHash)) {
            return false;
        }

        if (! $customerUser->hasVerifiedEmail()) {
            $customerUser->markEmailAsVerified();
            event(new Verified($customerUser));
        }

        return true;
    }
}
