<?php

declare(strict_types=1);

namespace App\Filament\Resources\TourCategories\Pages;

use App\Filament\Resources\TourCategories\TourCategoryResource;
use App\Models\TourCategory;
use App\Services\SeoService;
use App\Services\TourCategoryService;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

class EditTourCategory extends EditRecord
{
    protected static string $resource = TourCategoryResource::class;

    protected TourCategoryService $tourCategoryService;

    protected SeoService $seoService;

    public function boot(TourCategoryService $tourCategoryService, SeoService $seoService): void
    {
        $this->tourCategoryService = $tourCategoryService;
        $this->seoService = $seoService;
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->using(static fn (TourCategory $record, TourCategoryService $tourCategoryService): bool => $tourCategoryService->delete($record))
                ->failureNotificationTitle('Kategori tour tidak dapat dihapus karena masih memiliki tour terkait.'),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $record = $this->getRecord();

        if ($record instanceof TourCategory) {
            $data['seo'] = $this->seoService->getFormState($record);
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        if (! $record instanceof TourCategory) {
            throw new InvalidArgumentException('Expected record to be an instance of '.TourCategory::class.'.');
        }

        return $this->tourCategoryService->update($record, $data);
    }

    protected function afterSave(): void
    {
        $record = $this->getRecord();

        if ($record instanceof TourCategory) {
            $this->seoService->syncCategorySeoMedia($record);
        }
    }
}
