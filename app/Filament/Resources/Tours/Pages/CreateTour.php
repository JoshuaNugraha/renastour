<?php

declare(strict_types=1);

namespace App\Filament\Resources\Tours\Pages;

use App\Filament\Resources\Tours\TourResource;
use App\Models\Tour;
use App\Services\TourPhotoService;
use App\Services\TourService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateTour extends CreateRecord
{
    protected static string $resource = TourResource::class;

    protected TourService $tourService;

    protected TourPhotoService $tourPhotoService;

    public function boot(TourService $tourService, TourPhotoService $tourPhotoService): void
    {
        $this->tourService = $tourService;
        $this->tourPhotoService = $tourPhotoService;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        return $this->tourService->create($data);
    }

    protected function afterCreate(): void
    {
        $record = $this->getRecord();

        if ($record instanceof Tour) {
            $this->tourPhotoService->syncPhotosMetadataAndSeo($record);
        }
    }
}
