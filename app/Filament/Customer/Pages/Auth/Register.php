<?php

declare(strict_types=1);

namespace App\Filament\Customer\Pages\Auth;

use App\Models\User;
use App\Notifications\VerifyCustomerEmail;
use App\Services\CustomerRegistrationService;
use DanHarrin\LivewireRateLimiting\Exceptions\TooManyRequestsException;
use Filament\Auth\Events\Registered;
use Filament\Auth\Http\Responses\Contracts\RegistrationResponse;
use Filament\Auth\Pages\Register as BaseRegister;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Livewire\Features\SupportRedirects\Redirector;
use SensitiveParameter;

class Register extends BaseRegister
{
    public function register(): ?RegistrationResponse
    {
        try {
            $this->rateLimit(2);
        } catch (TooManyRequestsException $exception) {
            $this->getRateLimitedNotification($exception)?->send();

            return null;
        }

        if ($this->isRegisterRateLimited((string) ($this->data['email'] ?? ''))) {
            return null;
        }

        $registeredUser = $this->wrapInDatabaseTransaction(function (): Model {
            $this->callHook('beforeValidate');

            $formData = $this->form->getState();

            $this->callHook('afterValidate');

            $formData = $this->mutateFormDataBeforeRegister($formData);

            $this->callHook('beforeRegister');

            $createdUser = $this->handleRegistration($formData);

            $this->form->model($createdUser)->saveRelationships();

            $this->callHook('afterRegister');

            return $createdUser;
        });

        event(new Registered($registeredUser));

        if ($registeredUser instanceof User) {
            $registeredUser->notify(new VerifyCustomerEmail);
        }

        Notification::make()
            ->title('Pendaftaran berhasil')
            ->body('Tautan verifikasi telah dikirim ke email Anda. Silakan verifikasi email terlebih dahulu sebelum login.')
            ->success()
            ->persistent()
            ->send();

        return new class implements RegistrationResponse
        {
            public function toResponse($request): RedirectResponse|Redirector
            {
                return redirect()->route('filament.customer.auth.login');
            }
        };
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRegistration(#[SensitiveParameter] array $data): Model
    {
        return app(CustomerRegistrationService::class)->register($data);
    }
}
