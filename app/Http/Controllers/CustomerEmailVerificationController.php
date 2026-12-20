<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\CustomerEmailVerificationService;
use Filament\Notifications\Notification;
use Illuminate\Http\RedirectResponse;

class CustomerEmailVerificationController extends Controller
{
    public function __construct(
        private readonly CustomerEmailVerificationService $customerEmailVerificationService,
    ) {}

    public function show(int $id, string $hash): RedirectResponse
    {
        $isVerified = $this->customerEmailVerificationService->verify($id, $hash);

        if (! $isVerified) {
            abort(403, 'Tautan verifikasi email tidak valid.');
        }

        Notification::make()
            ->title('Email berhasil diverifikasi')
            ->body('Akun Anda sudah aktif. Silakan login untuk masuk ke Customer Portal.')
            ->success()
            ->persistent()
            ->send();

        return redirect()->route('filament.customer.auth.login');
    }
}
