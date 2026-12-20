<?php

declare(strict_types=1);

namespace App\Filament\Pages\Auth;

use App\Models\User;
use App\Services\UserService;
use Filament\Actions\Action;
use Filament\Auth\Pages\EditProfile as BaseEditProfile;
use Filament\Facades\Filament;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Components\Attributes\Unexposed;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use InvalidArgumentException;
use SensitiveParameter;

class EditProfile extends BaseEditProfile
{
    protected UserService $userService;

    #[Unexposed]
    public function boot(UserService $userService): void
    {
        $this->userService = $userService;
    }

    #[Unexposed]
    public static function getLabel(): string
    {
        return 'Edit Profil';
    }

    #[Unexposed]
    public function defaultForm(Schema $schema): Schema
    {
        return parent::defaultForm($schema)
            ->inlineLabel(false);
    }

    #[Unexposed]
    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Profil')
                    ->columns(2)
                    ->schema([
                        $this->getNameFormComponent(),
                        $this->getEmailFormComponent(),
                    ]),
                Section::make('Ganti Password')
                    ->description('Kosongkan jika tidak ingin mengganti password.')
                    ->schema([
                        $this->getPasswordFormComponent(),
                        $this->getPasswordConfirmationFormComponent(),
                        $this->getCurrentPasswordFormComponent(),
                    ]),
            ]);
    }

    protected function getNameFormComponent(): Component
    {
        return TextInput::make('name')
            ->label('Nama')
            ->required()
            ->maxLength(255)
            ->autofocus();
    }

    protected function getEmailFormComponent(): Component
    {
        return TextInput::make('email')
            ->label('Email')
            ->email()
            ->disabled()
            ->dehydrated(false)
            ->helperText('Email akun tidak dapat diubah.');
    }

    protected function getPasswordFormComponent(): Component
    {
        return TextInput::make('password')
            ->label('Password Baru')
            ->validationAttribute('password baru')
            ->password()
            ->revealable(filament()->arePasswordsRevealable())
            ->minLength(UserService::PASSWORD_MIN_LENGTH)
            ->maxLength(UserService::PASSWORD_MAX_LENGTH)
            ->rule(Password::default())
            ->showAllValidationMessages()
            ->autocomplete('new-password')
            ->helperText('8-16 karakter, mengandung huruf besar, huruf kecil, dan angka.')
            ->dehydrated(fn (#[SensitiveParameter] mixed $state): bool => filled($state))
            ->dehydrateStateUsing(fn (#[SensitiveParameter] string $state): string => Hash::make($state))
            ->live(debounce: 500)
            ->same('passwordConfirmation');
    }

    protected function getPasswordConfirmationFormComponent(): Component
    {
        return TextInput::make('passwordConfirmation')
            ->label('Konfirmasi Password Baru')
            ->validationAttribute('konfirmasi password baru')
            ->password()
            ->autocomplete('new-password')
            ->revealable(filament()->arePasswordsRevealable())
            ->minLength(UserService::PASSWORD_MIN_LENGTH)
            ->maxLength(UserService::PASSWORD_MAX_LENGTH)
            ->required()
            ->visible(fn (Get $get): bool => filled($get('password')))
            ->dehydrated(false);
    }

    protected function getCurrentPasswordFormComponent(): Component
    {
        return TextInput::make('currentPassword')
            ->label('Password Saat Ini')
            ->validationAttribute('password saat ini')
            ->password()
            ->autocomplete('current-password')
            ->currentPassword(guard: Filament::getAuthGuard())
            ->revealable(filament()->arePasswordsRevealable())
            ->required()
            ->visible(fn (Get $get): bool => filled($get('password')))
            ->dehydrated(false);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(#[SensitiveParameter] array $data): array
    {
        unset($data['email']);

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, #[SensitiveParameter] array $data): Model
    {
        if (! $record instanceof User) {
            throw new InvalidArgumentException('Expected record to be an instance of '.User::class.'.');
        }

        return $this->userService->updateProfile($record, $data);
    }

    protected function afterSave(): void
    {
        $this->data['currentPassword'] = null;
        $this->data['email'] = $this->getUser()->getAttributeValue('email');
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return 'Profil berhasil diperbarui';
    }

    protected function getSaveFormAction(): Action
    {
        return parent::getSaveFormAction()
            ->label('Simpan');
    }

    #[Unexposed]
    public function backAction(): Action
    {
        return parent::backAction()
            ->label('Kembali');
    }
}
