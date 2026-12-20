<?php

declare(strict_types=1);

namespace App\Filament\Customer\Pages\Auth;

use App\Services\CustomerRegistrationService;
use App\Services\UserService;
use DanHarrin\LivewireRateLimiting\Exceptions\TooManyRequestsException;
use Filament\Auth\Events\Registered;
use Filament\Auth\Http\Responses\Contracts\RegistrationResponse;
use Filament\Auth\Pages\Register as BaseRegister;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Component;
use Illuminate\Contracts\Auth\MustVerifyEmail;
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

        $this->sendEmailVerificationNotification($registeredUser);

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

    protected function sendEmailVerificationNotification(Model $user): void
    {
        if (! $user instanceof MustVerifyEmail || $user->hasVerifiedEmail()) {
            return;
        }

        $user->sendEmailVerificationNotification();
    }

    protected function getPasswordFormComponent(): Component
    {
        /** @var TextInput $component */
        $component = parent::getPasswordFormComponent();

        return $component
            ->minLength(UserService::PASSWORD_MIN_LENGTH)
            ->maxLength(UserService::PASSWORD_MAX_LENGTH);
    }

    protected function getPasswordConfirmationFormComponent(): Component
    {
        /** @var TextInput $component */
        $component = parent::getPasswordConfirmationFormComponent();

        return $component
            ->minLength(UserService::PASSWORD_MIN_LENGTH)
            ->maxLength(UserService::PASSWORD_MAX_LENGTH);
    }
}
