<?php

declare(strict_types=1);

namespace App\Filament\Customer\Pages\Auth;

use App\Models\User;
use App\Services\PaymentAccessService;
use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Facades\Filament;
use Filament\Support\Components\Attributes\Exposed;
use Filament\Support\Components\Attributes\Unexposed;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Features\SupportRedirects\Redirector;

class Login extends BaseLogin
{
    #[Locked]
    public ?string $redirectTarget = null;

    #[Unexposed]
    public function mount(): void
    {
        $paymentAccessService = app(PaymentAccessService::class);
        $this->redirectTarget = $paymentAccessService
            ->resolveRedirectTarget(request()->query('redirect'))
            ?->value;

        $authenticatedUser = Filament::auth()->user();

        if ($authenticatedUser instanceof User && $authenticatedUser->canAccessPanel(Filament::getCurrentOrDefaultPanel())) {
            $redirectUrl = $paymentAccessService->resolveRedirectUrl($this->redirectTarget);

            if ($redirectUrl !== null) {
                redirect()->to($redirectUrl);

                return;
            }

            redirect()->intended(Filament::getUrl());

            return;
        }

        $this->form->fill();
    }

    #[Exposed]
    public function authenticate(): ?LoginResponse
    {
        $loginResponse = parent::authenticate();

        if ($loginResponse === null) {
            return null;
        }

        $redirectUrl = app(PaymentAccessService::class)->resolveRedirectUrl($this->redirectTarget);

        if ($redirectUrl === null) {
            return $loginResponse;
        }

        return new class($redirectUrl) implements LoginResponse
        {
            public function __construct(
                private readonly string $redirectUrl,
            ) {}

            public function toResponse($request): RedirectResponse|Redirector
            {
                return redirect()->to($this->redirectUrl);
            }
        };
    }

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
