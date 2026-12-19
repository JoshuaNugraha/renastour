<?php

declare(strict_types=1);

namespace App\Filament\Resources\Tours\RelationManagers;

use App\Models\Tour;
use App\Models\TourVariant;
use App\Services\TourVariantService;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Authorization\DenyResponse;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\RecordActionsPosition;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use InvalidArgumentException;

class VariantsRelationManager extends RelationManager
{
    protected static string $relationship = 'variants';

    protected static ?string $title = 'Tour Variants (Jadwal Keberangkatan)';

    protected static ?string $modelLabel = 'Tour Variant';

    protected static ?string $pluralModelLabel = 'Tour Variants';

    public static function getTabComponent(Model $ownerRecord, string $pageClass): Tab
    {
        $count = $ownerRecord instanceof Tour ? $ownerRecord->variants()->count() : 0;

        return Tab::make('Tour Variants')
            ->icon(Heroicon::OutlinedCalendarDays)
            ->badge($count > 0 ? (string) $count : null)
            ->badgeColor('primary');
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                TextInput::make('code')
                    ->label('Kode Varian')
                    ->required()
                    ->maxLength(50)
                    ->unique(table: TourVariant::class, column: 'code', ignoreRecord: true)
                    ->placeholder('Contoh: RNS-SG-001-20261218'),
                Toggle::make('is_active')
                    ->label('Status Aktif')
                    ->default(true)
                    ->helperText('Varian yang sudah memiliki transaksi tidak dapat dihapus, hanya dapat dinonaktifkan.'),
                DatePicker::make('date_from')
                    ->label('Tanggal Berangkat')
                    ->native(false)
                    ->displayFormat('d M Y')
                    ->live()
                    ->afterStateUpdated(static fn (Get $get, Set $set) => self::syncDurationFromDates($get, $set))
                    ->required(),
                DatePicker::make('date_to')
                    ->label('Tanggal Pulang')
                    ->native(false)
                    ->displayFormat('d M Y')
                    ->live()
                    ->afterStateUpdated(static fn (Get $get, Set $set) => self::syncDurationFromDates($get, $set))
                    ->afterOrEqual('date_from')
                    ->required(),
                TextInput::make('day')
                    ->label('Durasi (Hari)')
                    ->integer()
                    ->minValue(1)
                    ->required(),
                TextInput::make('night')
                    ->label('Durasi (Malam)')
                    ->integer()
                    ->minValue(0)
                    ->required(),
                TextInput::make('price_adult')
                    ->label('Harga Dewasa')
                    ->prefix('Rp')
                    ->numeric()
                    ->minValue(0)
                    ->required(),
                TextInput::make('price_child')
                    ->label('Harga Anak')
                    ->prefix('Rp')
                    ->numeric()
                    ->minValue(0)
                    ->default(0)
                    ->required(),
                TextInput::make('quota')
                    ->label('Kuota Kursi')
                    ->integer()
                    ->minValue(1)
                    ->nullable()
                    ->helperText('Kosongkan jika kuota tidak dibatasi.')
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('code')
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query
                ->with(['creator', 'updater'])
                ->withUsageCounts())
            ->defaultSort('date_from')
            ->columns([
                TextColumn::make('code')
                    ->label('Kode Varian')
                    ->badge()
                    ->color('gray')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('date_from')
                    ->label('Jadwal')
                    ->formatStateUsing(static function (mixed $state, TourVariant $record): string {
                        $dateFromLabel = $record->date_from->format('d M Y');
                        $dateToLabel = $record->date_to->format('d M Y');

                        return "{$dateFromLabel} – {$dateToLabel}";
                    })
                    ->sortable(),
                TextColumn::make('duration')
                    ->label('Durasi')
                    ->state(static fn (TourVariant $record): string => "{$record->day}H {$record->night}M")
                    ->sortable(query: static fn (Builder $query, string $direction): Builder => $query->orderBy('day', $direction)),
                TextColumn::make('price_adult')
                    ->label('Harga Dewasa')
                    ->money(currency: 'IDR', locale: 'id', decimalPlaces: 0)
                    ->sortable(),
                TextColumn::make('price_child')
                    ->label('Harga Anak')
                    ->money(currency: 'IDR', locale: 'id', decimalPlaces: 0)
                    ->sortable(),
                TextColumn::make('quota')
                    ->label('Kuota')
                    ->numeric()
                    ->placeholder('Tanpa Batas')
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
                TernaryFilter::make('is_active')
                    ->label('Status')
                    ->trueLabel('Varian Aktif')
                    ->falseLabel('Varian Nonaktif')
                    ->placeholder('Semua Status'),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Tambah Varian')
                    ->using(function (array $data, TourVariantService $tourVariantService): TourVariant {
                        $ownerRecord = $this->getOwnerRecord();

                        if (! $ownerRecord instanceof Tour) {
                            throw new InvalidArgumentException('Expected owner record to be an instance of '.Tour::class.'.');
                        }

                        return $tourVariantService->create($ownerRecord, $data);
                    }),
            ])
            ->recordActionsColumnLabel('Action')
            ->recordActions([
                EditAction::make()
                    ->using(static fn (TourVariant $record, array $data, TourVariantService $tourVariantService): TourVariant => $tourVariantService->update($record, $data)),
                Action::make('deactivate')
                    ->label('Nonaktifkan')
                    ->icon(Heroicon::OutlinedPauseCircle)
                    ->color('warning')
                    ->requiresConfirmation()
                    ->modalHeading('Nonaktifkan Varian Tour')
                    ->modalDescription(static fn (TourVariant $record): string => "Varian \"{$record->code}\" akan dinonaktifkan.")
                    ->authorize(fn (TourVariant $record): bool => $this->canEdit($record))
                    ->visible(static fn (TourVariant $record): bool => $record->is_active)
                    ->action(static function (TourVariant $record, TourVariantService $tourVariantService): void {
                        $tourVariantService->setActiveStatus($record, false);

                        Notification::make()
                            ->success()
                            ->title('Varian tour berhasil dinonaktifkan')
                            ->send();
                    }),
                Action::make('activate')
                    ->label('Aktifkan')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Aktifkan Varian Tour')
                    ->modalDescription(static fn (TourVariant $record): string => "Varian \"{$record->code}\" akan diaktifkan kembali.")
                    ->authorize(fn (TourVariant $record): bool => $this->canEdit($record))
                    ->visible(static fn (TourVariant $record): bool => ! $record->is_active)
                    ->action(static function (TourVariant $record, TourVariantService $tourVariantService): void {
                        $tourVariantService->setActiveStatus($record, true);

                        Notification::make()
                            ->success()
                            ->title('Varian tour berhasil diaktifkan')
                            ->send();
                    }),
                DeleteAction::make()
                    ->using(static fn (TourVariant $record, TourVariantService $tourVariantService): bool => $tourVariantService->delete($record))
                    ->failureNotificationTitle(static fn (TourVariant $record): string => $record->getDeleteBlockedReason(fresh: true) ?? 'Varian tour ini tidak dapat dihapus. Silakan nonaktifkan varian ini.'),
            ], position: RecordActionsPosition::AfterColumns)
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('deactivateBulk')
                        ->label('Nonaktifkan Terpilih')
                        ->icon(Heroicon::OutlinedPauseCircle)
                        ->color('warning')
                        ->requiresConfirmation()
                        ->authorizeIndividualRecords('update')
                        ->action(static function (Collection $records, TourVariantService $tourVariantService): void {
                            $records->each(static function (TourVariant $record) use ($tourVariantService): void {
                                if ($record->is_active) {
                                    $tourVariantService->setActiveStatus($record, false);
                                }
                            });
                        })
                        ->successNotificationTitle('Varian terpilih berhasil dinonaktifkan')
                        ->deselectRecordsAfterCompletion(),
                    BulkAction::make('activateBulk')
                        ->label('Aktifkan Terpilih')
                        ->icon(Heroicon::OutlinedCheckCircle)
                        ->color('success')
                        ->requiresConfirmation()
                        ->authorizeIndividualRecords('update')
                        ->action(static function (Collection $records, TourVariantService $tourVariantService): void {
                            $records->each(static function (TourVariant $record) use ($tourVariantService): void {
                                if (! $record->is_active) {
                                    $tourVariantService->setActiveStatus($record, true);
                                }
                            });
                        })
                        ->successNotificationTitle('Varian terpilih berhasil diaktifkan')
                        ->deselectRecordsAfterCompletion(),
                    DeleteBulkAction::make()
                        ->authorizeIndividualRecords(),
                ]),
            ]);
    }

    protected function getDeleteAuthorizationResponse(Model $record): Response
    {
        $response = parent::getDeleteAuthorizationResponse($record);

        if ($response->denied()) {
            return $response;
        }

        if ($record instanceof TourVariant && ! $record->canBeDeleted()) {
            return DenyResponse::make(
                key: 'tour_variant_cannot_be_deleted',
                message: static fn (int $failureCount, int $totalCount): string => $totalCount === 1
                    ? ($record->getDeleteBlockedReason() ?? 'Varian tour ini tidak dapat dihapus. Silakan nonaktifkan varian ini.')
                    : "{$failureCount} dari {$totalCount} varian tour tidak dapat dihapus karena sudah memiliki transaksi atau promo. Silakan nonaktifkan varian tersebut.",
            );
        }

        return $response;
    }

    private static function syncDurationFromDates(Get $get, Set $set): void
    {
        $rawDateFrom = $get('date_from');
        $rawDateTo = $get('date_to');

        if (blank($rawDateFrom) || blank($rawDateTo)) {
            return;
        }

        if (filled($get('day')) && filled($get('night'))) {
            return;
        }

        $dateFrom = Carbon::parse((string) $rawDateFrom)->startOfDay();
        $dateTo = Carbon::parse((string) $rawDateTo)->startOfDay();

        if ($dateTo->lt($dateFrom)) {
            return;
        }

        $nightCount = (int) $dateFrom->diffInDays($dateTo);

        if (blank($get('day'))) {
            $set('day', $nightCount + 1);
        }

        if (blank($get('night'))) {
            $set('night', $nightCount);
        }
    }
}
