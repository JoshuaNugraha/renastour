<?php

declare(strict_types=1);

namespace App\Filament\Resources\GalleryCategories\Pages;

use App\Filament\Resources\GalleryCategories\GalleryCategoryResource;
use App\Models\GalleryCategory;
use App\Services\GalleryCategoryService;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

class EditGalleryCategory extends EditRecord
{
    protected static string $resource = GalleryCategoryResource::class;

    protected GalleryCategoryService $galleryCategoryService;

    public function boot(GalleryCategoryService $galleryCategoryService): void
    {
        $this->galleryCategoryService = $galleryCategoryService;
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->using(static fn (GalleryCategory $record, GalleryCategoryService $galleryCategoryService): bool => $galleryCategoryService->delete($record))
                ->failureNotificationTitle('Kategori gallery tidak dapat dihapus karena masih memiliki foto gallery terkait.'),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        if (! $record instanceof GalleryCategory) {
            throw new InvalidArgumentException('Expected record to be an instance of '.GalleryCategory::class.'.');
        }

        return $this->galleryCategoryService->update($record, $data);
    }

    protected function afterSave(): void
    {
        $record = $this->getRecord();

        if ($record instanceof GalleryCategory) {
            $this->galleryCategoryService->syncMediaMetadataAndSeo($record);
        }
    }
}
