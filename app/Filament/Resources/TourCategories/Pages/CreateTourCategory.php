<?php

declare(strict_types=1);

namespace App\Filament\Resources\TourCategories\Pages;

use App\Filament\Resources\TourCategories\TourCategoryResource;
use App\Models\TourCategory;
use App\Services\SeoService;
use App\Services\TourCategoryService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateTourCategory extends CreateRecord
{
    protected static string $resource = TourCategoryResource::class;

    protected TourCategoryService $tourCategoryService;

    protected SeoService $seoService;

    public function boot(TourCategoryService $tourCategoryService, SeoService $seoService): void
    {
        $this->tourCategoryService = $tourCategoryService;
        $this->seoService = $seoService;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        return $this->tourCategoryService->create($data);
    }

    protected function afterCreate(): void
    {
        $record = $this->getRecord();

        if ($record instanceof TourCategory) {
            $this->seoService->syncCategorySeoMedia($record);
        }
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
