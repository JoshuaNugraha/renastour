<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use App\Services\UserService;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected UserService $userService;

    public function boot(UserService $userService): void
    {
        $this->userService = $userService;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $record = $this->getRecord();

        if ($record instanceof User) {
            $data['role'] = $record->roles->first()?->name;
            $data['is_email_verified'] = $record->hasVerifiedEmail();
        }

        return $data;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('verifyEmail')
                ->label('Verifikasi Email')
                ->icon(Heroicon::OutlinedCheckBadge)
                ->color('success')
                ->visible(function (): bool {
                    $record = $this->getRecord();

                    return $record instanceof User && ! $record->hasVerifiedEmail();
                })
                ->requiresConfirmation()
                ->modalHeading('Verifikasi Email User')
                ->modalDescription(function (): string {
                    $record = $this->getRecord();
                    $email = $record instanceof User ? $record->email : '';

                    return "Verifikasi email {$email} secara manual?";
                })
                ->modalSubmitActionLabel('Ya, Verifikasi')
                ->action(function (): void {
                    $record = $this->getRecord();

                    if ($record instanceof User && $this->userService->verifyEmail($record)) {
                        $this->data['is_email_verified'] = true;

                        Notification::make()
                            ->title('Email user berhasil diverifikasi')
                            ->success()
                            ->send();
                    }
                }),
            DeleteAction::make()
                ->using(static function (User $record, UserService $userService): bool {
                    $currentUser = Auth::user();

                    return $userService->delete($record, $currentUser instanceof User ? $currentUser : null);
                })
                ->failureNotificationTitle('Akun yang sedang login tidak dapat dihapus.'),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        if (! $record instanceof User) {
            throw new InvalidArgumentException('Expected record to be an instance of '.User::class.'.');
        }

        return $this->userService->update($record, $data);
    }
}
