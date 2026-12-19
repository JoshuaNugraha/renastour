<?php

declare(strict_types=1);

namespace App\Filament\Resources\Tours\Pages;

use App\Filament\Resources\Tours\TourResource;
use App\Models\Tour;
use App\Services\TourPhotoService;
use App\Services\TourService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

class EditTour extends EditRecord
{
    protected static string $resource = TourResource::class;

    protected TourService $tourService;

    protected TourPhotoService $tourPhotoService;

    public function boot(TourService $tourService, TourPhotoService $tourPhotoService): void
    {
        $this->tourService = $tourService;
        $this->tourPhotoService = $tourPhotoService;
    }

    public function hasCombinedRelationManagerTabsWithContent(): bool
    {
        return true;
    }

    public function getContentTabLabel(): ?string
    {
        return 'Detail Tour';
    }

    public function getContentTabIcon(): string|BackedEnum|Htmlable|null
    {
        return Heroicon::OutlinedGlobeAsiaAustralia;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('deactivate')
                ->label('Nonaktifkan')
                ->icon(Heroicon::OutlinedPauseCircle)
                ->color('warning')
                ->requiresConfirmation()
                ->modalHeading('Nonaktifkan Tour')
                ->modalDescription('Tour ini akan dipindahkan ke daftar Tour Nonaktif.')
                ->authorize(fn (): bool => TourResource::canEdit($this->getTourRecord()))
                ->visible(fn (): bool => $this->getTourRecord()->is_active)
                ->action(function (): void {
                    $this->tourService->setActiveStatus($this->getTourRecord(), false);
                    $this->refreshFormData(['is_active']);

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
                ->modalDescription('Tour ini akan dipindahkan kembali ke daftar Tour Aktif.')
                ->authorize(fn (): bool => TourResource::canEdit($this->getTourRecord()))
                ->visible(fn (): bool => ! $this->getTourRecord()->is_active)
                ->action(function (): void {
                    $this->tourService->setActiveStatus($this->getTourRecord(), true);
                    $this->refreshFormData(['is_active']);

                    Notification::make()
                        ->success()
                        ->title('Tour berhasil diaktifkan')
                        ->send();
                }),
            DeleteAction::make()
                ->using(static fn (Tour $record, TourService $tourService): bool => $tourService->delete($record))
                ->failureNotificationTitle(static fn (Tour $record): string => $record->getDeleteBlockedReason(fresh: true) ?? 'Tour ini tidak dapat dihapus. Silakan nonaktifkan tour ini.'),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        if (! $record instanceof Tour) {
            throw new InvalidArgumentException('Expected record to be an instance of '.Tour::class.'.');
        }

        return $this->tourService->update($record, $data);
    }

    protected function afterSave(): void
    {
        $this->tourPhotoService->syncPhotosMetadataAndSeo($this->getTourRecord());
    }

    private function getTourRecord(): Tour
    {
        $record = $this->getRecord();

        if (! $record instanceof Tour) {
            throw new InvalidArgumentException('Expected record to be an instance of '.Tour::class.'.');
        }

        return $record;
    }
}
