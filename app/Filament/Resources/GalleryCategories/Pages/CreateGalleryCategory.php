<?php

declare(strict_types=1);

namespace App\Filament\Resources\GalleryCategories\Pages;

use App\Filament\Resources\GalleryCategories\GalleryCategoryResource;
use App\Models\GalleryCategory;
use App\Services\GalleryCategoryService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateGalleryCategory extends CreateRecord
{
    protected static string $resource = GalleryCategoryResource::class;

    protected GalleryCategoryService $galleryCategoryService;

    public function boot(GalleryCategoryService $galleryCategoryService): void
    {
        $this->galleryCategoryService = $galleryCategoryService;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        return $this->galleryCategoryService->create($data);
    }

    protected function afterCreate(): void
    {
        $record = $this->getRecord();

        if ($record instanceof GalleryCategory) {
            $this->galleryCategoryService->syncMediaMetadataAndSeo($record);
        }
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
