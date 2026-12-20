<?php

declare(strict_types=1);

namespace App\Filament\Resources\Customers\Tables;

use App\Models\User;
use App\Services\UserService;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class CustomersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')
                    ->label('Nama')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('email')
                    ->label('Email')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('verification_status')
                    ->label('Status Verifikasi')
                    ->badge()
                    ->state(static fn (User $record): string => $record->hasVerifiedEmail() ? 'Terverifikasi' : 'Belum Verifikasi')
                    ->icon(static fn (User $record): Heroicon => $record->hasVerifiedEmail() ? Heroicon::OutlinedCheckCircle : Heroicon::OutlinedClock)
                    ->color(static fn (User $record): string => $record->hasVerifiedEmail() ? 'success' : 'warning'),
                TextColumn::make('email_verified_at')
                    ->label('Waktu Verifikasi')
                    ->dateTime('d M Y H:i')
                    ->placeholder('-')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->dateTime('d M Y H:i')
                    ->sortable()
                    ->toggleable(),
            ])
            ->filters([
                SelectFilter::make('verification_status')
                    ->label('Status Verifikasi')
                    ->options([
                        'verified' => 'Terverifikasi',
                        'unverified' => 'Belum Verifikasi',
                    ])
                    ->query(static function (Builder $query, array $data): Builder {
                        return match ($data['value'] ?? null) {
                            'verified' => $query->whereNotNull('email_verified_at'),
                            'unverified' => $query->whereNull('email_verified_at'),
                            default => $query,
                        };
                    }),
            ])
            ->recordActions([
                Action::make('verifyEmail')
                    ->label('Verifikasi Email')
                    ->icon(Heroicon::OutlinedCheckBadge)
                    ->color('success')
                    ->visible(static fn (User $record): bool => ! $record->hasVerifiedEmail())
                    ->requiresConfirmation()
                    ->modalHeading('Verifikasi Email Customer')
                    ->modalDescription(static fn (User $record): string => "Verifikasi email {$record->email} secara manual?")
                    ->modalSubmitActionLabel('Ya, Verifikasi')
                    ->action(static function (User $record, UserService $userService): void {
                        if ($userService->verifyEmail($record)) {
                            Notification::make()
                                ->title('Email customer berhasil diverifikasi')
                                ->success()
                                ->send();
                        }
                    }),
                EditAction::make(),
                DeleteAction::make()
                    ->using(static function (User $record, UserService $userService): bool {
                        $currentUser = Auth::user();

                        return $userService->delete($record, $currentUser instanceof User ? $currentUser : null);
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->authorizeIndividualRecords(),
                ]),
            ]);
    }
}
