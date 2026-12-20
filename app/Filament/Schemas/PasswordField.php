<?php

declare(strict_types=1);

namespace App\Filament\Schemas;

use App\Services\UserService;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Icons\Heroicon;
use Illuminate\Validation\Rules\Password;

class PasswordField
{
    public static function make(string $name = 'password'): TextInput
    {
        return TextInput::make($name)
            ->label('Password')
            ->password()
            ->revealable()
            ->copyable(copyMessage: 'Password disalin')
            ->minLength(UserService::PASSWORD_MIN_LENGTH)
            ->maxLength(UserService::PASSWORD_MAX_LENGTH)
            ->rule(Password::default())
            ->showAllValidationMessages()
            ->required(static fn (string $operation): bool => $operation === 'create')
            ->nullable(static fn (string $operation): bool => $operation !== 'create')
            ->dehydrated(static fn (?string $state): bool => filled($state))
            ->suffixAction(
                Action::make('generatePassword')
                    ->label('Generate Password')
                    ->icon(Heroicon::OutlinedSparkles)
                    ->tooltip('Generate Password')
                    ->action(static function (Set $set, UserService $userService) use ($name): void {
                        $set($name, $userService->generatePassword());
                    }),
            );
    }
}
