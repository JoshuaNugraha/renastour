<?php

declare(strict_types=1);

namespace App\Filament\Resources\Galleries\Pages;

use App\Filament\Resources\Galleries\GalleryResource;
use App\Models\Gallery;
use App\Services\GalleryService;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

class EditGallery extends EditRecord
{
    protected static string $resource = GalleryResource::class;

    protected GalleryService $galleryService;

    public function boot(GalleryService $galleryService): void
    {
        $this->galleryService = $galleryService;
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->using(static fn (Gallery $record, GalleryService $galleryService): bool => $galleryService->delete($record)),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        if (! $record instanceof Gallery) {
            throw new InvalidArgumentException('Expected record to be an instance of '.Gallery::class.'.');
        }

        return $this->galleryService->update($record, $data);
    }

    protected function afterSave(): void
    {
        $record = $this->getRecord();

        if ($record instanceof Gallery) {
            $this->galleryService->syncMediaMetadataAndSeo($record);
        }
    }
}
