<?php

declare(strict_types=1);

namespace App\Filament\Resources\Tours\RelationManagers;

use App\Models\Itinerary;
use App\Models\Tour;
use App\Models\TourVariant;
use App\Services\ItineraryService;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\RecordActionsPosition;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;
use InvalidArgumentException;

class ItinerariesRelationManager extends RelationManager
{
    protected static string $relationship = 'itineraries';

    protected static ?string $title = 'Itinerary Perjalanan';

    protected static ?string $modelLabel = 'Itinerary';

    protected static ?string $pluralModelLabel = 'Itinerary';

    public static function getTabComponent(Model $ownerRecord, string $pageClass): Tab
    {
        $count = $ownerRecord instanceof Tour ? $ownerRecord->itineraries()->count() : 0;

        return Tab::make('Itinerary')
            ->icon(Heroicon::OutlinedQueueList)
            ->badge($count > 0 ? (string) $count : null)
            ->badgeColor('info');
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                TextInput::make('day')
                    ->label('Hari Ke-')
                    ->integer()
                    ->minValue(1)
                    ->maxValue(365)
                    ->default(fn (): int => $this->resolveNextDayNumber())
                    ->required(),
                Select::make('tour_variant_id')
                    ->label('Varian Jadwal (Opsional)')
                    ->placeholder('Default (Semua Jadwal Tour)')
                    ->options(fn (): array => $this->getOwnerVariantOptions())
                    ->searchable()
                    ->preload()
                    ->nullable()
                    ->rule(fn (): Exists => Rule::exists('tour_variants', 'id')->where('tour_id', $this->getOwnerTour()->id))
                    ->helperText('Kosongkan jika itinerary berlaku untuk seluruh jadwal default tour ini.'),
                TextInput::make('title')
                    ->label('Judul Kegiatan')
                    ->required()
                    ->maxLength(255)
                    ->placeholder('Contoh: Jakarta - Singapore Changi Airport - Jewel Changi')
                    ->columnSpanFull(),
                Textarea::make('description')
                    ->label('Deskripsi Kegiatan')
                    ->rows(4)
                    ->nullable()
                    ->placeholder('Tuliskan rincian aktivitas harian, kunjungan destinasi, dan jadwal makan...')
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('title')
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query
                ->with(['tourVariant', 'creator', 'updater'])
                ->orderBy('day')
                ->orderBy('id'))
            ->defaultSort('day')
            ->columns([
                TextColumn::make('day')
                    ->label('Hari')
                    ->badge()
                    ->color('info')
                    ->formatStateUsing(static fn (int $state): string => "Hari {$state}")
                    ->sortable(),
                TextColumn::make('tourVariant.code')
                    ->label('Varian Jadwal')
                    ->badge()
                    ->color('gray')
                    ->placeholder('Default Tour')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('title')
                    ->label('Judul Kegiatan')
                    ->searchable()
                    ->sortable()
                    ->wrap(),
                TextColumn::make('description')
                    ->label('Deskripsi')
                    ->limit(90)
                    ->wrap()
                    ->placeholder('-')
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
                SelectFilter::make('scope')
                    ->label('Cakupan Jadwal')
                    ->placeholder('Semua Itinerary')
                    ->options(fn (): array => ['default' => 'Default Tour (Semua Jadwal)'] + $this->getOwnerVariantOptions())
                    ->query(static function (Builder $query, array $data): Builder {
                        $value = $data['value'] ?? null;

                        if ($value === null || $value === '') {
                            return $query;
                        }

                        if ($value === 'default') {
                            return $query->whereNull('tour_variant_id');
                        }

                        return $query->where('tour_variant_id', (int) $value);
                    }),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Tambah Itinerary')
                    ->using(fn (array $data, ItineraryService $itineraryService): Itinerary => $itineraryService->create($this->getOwnerTour(), $data)),
            ])
            ->recordActionsColumnLabel('Action')
            ->recordActions([
                EditAction::make()
                    ->using(static fn (Itinerary $record, array $data, ItineraryService $itineraryService): Itinerary => $itineraryService->update($record, $data)),
                DeleteAction::make()
                    ->using(static fn (Itinerary $record, ItineraryService $itineraryService): bool => $itineraryService->delete($record)),
            ], position: RecordActionsPosition::AfterColumns)
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->authorizeIndividualRecords(),
                ]),
            ]);
    }

    /**
     * @return array<int, string>
     */
    private function getOwnerVariantOptions(): array
    {
        return $this->getOwnerTour()
            ->variants()
            ->orderBy('date_from')
            ->orderBy('id')
            ->get()
            ->mapWithKeys(static function (TourVariant $variant): array {
                $dateRange = "{$variant->date_from->format('d M Y')} - {$variant->date_to->format('d M Y')}";

                return [(int) $variant->id => "{$variant->code} ({$dateRange})"];
            })
            ->all();
    }

    private function resolveNextDayNumber(): int
    {
        $maxDay = $this->getOwnerTour()->itineraries()->max('day');

        return is_numeric($maxDay) ? ((int) $maxDay + 1) : 1;
    }

    private function getOwnerTour(): Tour
    {
        $ownerRecord = $this->getOwnerRecord();

        if (! $ownerRecord instanceof Tour) {
            throw new InvalidArgumentException('Expected owner record to be an instance of '.Tour::class.'.');
        }

        return $ownerRecord;
    }
}
