<?php

declare(strict_types=1);

namespace App\Filament\Resources\Tours\Tables;

use App\Filament\Resources\Tours\TourResource;
use App\Models\Tour;
use App\Models\TourPhoto;
use App\Services\TourService;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\SpatieMediaLibraryImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\RecordActionsPosition;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class ToursTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                SpatieMediaLibraryImageColumn::make('primaryPhoto.image')
                    ->label('Foto')
                    ->collection(TourPhoto::MEDIA_COLLECTION)
                    ->square()
                    ->imageSize(48)
                    ->toggleable(),
                TextColumn::make('code')
                    ->label('Kode')
                    ->badge()
                    ->color('gray')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label('Nama Tour')
                    ->searchable()
                    ->sortable()
                    ->wrap(),
                TextColumn::make('category.name')
                    ->label('Kategori')
                    ->badge()
                    ->color('info')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('route')
                    ->label('Rute')
                    ->state(static fn (Tour $record): string => "{$record->place_from} → {$record->place_to}")
                    ->searchable(['place_from', 'place_to'])
                    ->toggleable(),
                TextColumn::make('date_from')
                    ->label('Jadwal')
                    ->formatStateUsing(static function (mixed $state, Tour $record): string {
                        if ($record->date_from === null && $record->date_to === null) {
                            return '-';
                        }

                        $dateFromLabel = $record->date_from?->format('d M Y') ?? '?';
                        $dateToLabel = $record->date_to?->format('d M Y');

                        return $dateToLabel !== null ? "{$dateFromLabel} – {$dateToLabel}" : $dateFromLabel;
                    })
                    ->placeholder('-')
                    ->sortable(),
                TextColumn::make('price_adult')
                    ->label('Harga Dewasa')
                    ->money(currency: 'IDR', locale: 'id', decimalPlaces: 0)
                    ->placeholder('-')
                    ->sortable(),
                TextColumn::make('variants_count')
                    ->label('Varian')
                    ->numeric()
                    ->badge()
                    ->color(static fn (int $state): string => $state > 0 ? 'primary' : 'gray')
                    ->sortable(),
                TextColumn::make('is_active')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(static fn (bool $state): string => $state ? 'Aktif' : 'Nonaktif')
                    ->color(static fn (bool $state): string => $state ? 'success' : 'gray')
                    ->sortable(),
                TextColumn::make('transactions_count')
                    ->label('Transaksi')
                    ->numeric()
                    ->badge()
                    ->color(static fn (int $state): string => $state > 0 ? 'warning' : 'gray')
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('updater.name')
                    ->label('Updated By')
                    ->placeholder('System')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->label('Updated At')
                    ->dateTime('d M Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('category_id')
                    ->label('Kategori')
                    ->relationship('category', 'name')
                    ->searchable()
                    ->preload(),
                TernaryFilter::make('variants')
                    ->label('Varian Jadwal')
                    ->trueLabel('Memiliki Varian')
                    ->falseLabel('Tanpa Varian')
                    ->placeholder('Semua')
                    ->queries(
                        true: static fn (Builder $query): Builder => $query->whereHas('variants'),
                        false: static fn (Builder $query): Builder => $query->whereDoesntHave('variants'),
                    ),
            ])
            ->recordActionsColumnLabel('Action')
            ->recordActions([
                EditAction::make(),
                Action::make('deactivate')
                    ->label('Nonaktifkan')
                    ->icon(Heroicon::OutlinedPauseCircle)
                    ->color('warning')
                    ->requiresConfirmation()
                    ->modalHeading('Nonaktifkan Tour')
                    ->modalDescription(static fn (Tour $record): string => "Tour \"{$record->name}\" akan dipindahkan ke daftar Tour Nonaktif.")
                    ->authorize(static fn (Tour $record): bool => TourResource::canEdit($record))
                    ->visible(static fn (Tour $record): bool => $record->is_active)
                    ->action(static function (Tour $record, TourService $tourService): void {
                        $tourService->setActiveStatus($record, false);

                        Notification::make()
                            ->success()
                            ->title('Tour berhasil dinonaktifkan')
                            ->send();
                    }),
                Action::make('activate')
                    ->label('Aktifkan')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Aktifkan Tour')
                    ->modalDescription(static fn (Tour $record): string => "Tour \"{$record->name}\" akan dipindahkan kembali ke daftar Tour Aktif.")
                    ->authorize(static fn (Tour $record): bool => TourResource::canEdit($record))
                    ->visible(static fn (Tour $record): bool => ! $record->is_active)
                    ->action(static function (Tour $record, TourService $tourService): void {
                        $tourService->setActiveStatus($record, true);

                        Notification::make()
                            ->success()
                            ->title('Tour berhasil diaktifkan')
                            ->send();
                    }),
                DeleteAction::make()
                    ->using(static fn (Tour $record, TourService $tourService): bool => $tourService->delete($record))
                    ->failureNotificationTitle(static fn (Tour $record): string => $record->getDeleteBlockedReason(fresh: true) ?? 'Tour ini tidak dapat dihapus. Silakan nonaktifkan tour ini.'),
            ], position: RecordActionsPosition::AfterColumns)
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('deactivateBulk')
                        ->label('Nonaktifkan Terpilih')
                        ->icon(Heroicon::OutlinedPauseCircle)
                        ->color('warning')
                        ->requiresConfirmation()
                        ->authorizeIndividualRecords('update')
                        ->action(static function (Collection $records, TourService $tourService): void {
                            $records->each(static function (Tour $record) use ($tourService): void {
                                if ($record->is_active) {
                                    $tourService->setActiveStatus($record, false);
                                }
                            });
                        })
                        ->successNotificationTitle('Tour terpilih berhasil dinonaktifkan')
                        ->deselectRecordsAfterCompletion(),
                    BulkAction::make('activateBulk')
                        ->label('Aktifkan Terpilih')
                        ->icon(Heroicon::OutlinedCheckCircle)
                        ->color('success')
                        ->requiresConfirmation()
                        ->authorizeIndividualRecords('update')
                        ->action(static function (Collection $records, TourService $tourService): void {
                            $records->each(static function (Tour $record) use ($tourService): void {
                                if (! $record->is_active) {
                                    $tourService->setActiveStatus($record, true);
                                }
                            });
                        })
                        ->successNotificationTitle('Tour terpilih berhasil diaktifkan')
                        ->deselectRecordsAfterCompletion(),
                    DeleteBulkAction::make()
                        ->authorizeIndividualRecords(),
                ]),
            ]);
    }
}
