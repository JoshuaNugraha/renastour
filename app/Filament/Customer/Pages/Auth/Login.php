<?php

declare(strict_types=1);

namespace App\Filament\Customer\Pages\Auth;

use App\Models\User;
use Filament\Auth\Pages\Login as BaseLogin;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Validation\ValidationException;

class Login extends BaseLogin
{
    protected function isUserAllowedToAccessPanel(Authenticatable $user): bool
    {
        if ($user instanceof User && $user->isCustomer() && ! $user->hasVerifiedEmail()) {
            throw ValidationException::withMessages([
                'data.email' => 'Email Anda belum diverifikasi. Silakan cek kotak masuk email Anda dan klik tautan verifikasi terlebih dahulu.',
            ]);
        }

        return parent::isUserAllowedToAccessPanel($user);
    }
}
