<?php

declare(strict_types=1);

namespace App\Filament\Resources\Settings\Pages;

use App\Enums\PageKey;
use App\Filament\Resources\Settings\SettingResource;
use App\Models\Page;
use App\Services\CompanyProfileSettingService;
use App\Services\FooterSettingService;
use App\Services\HomeSettingService;
use App\Services\SettingService;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

class EditSetting extends EditRecord
{
    protected static string $resource = SettingResource::class;

    protected SettingService $settingService;

    protected HomeSettingService $homeSettingService;

    protected FooterSettingService $footerSettingService;

    protected CompanyProfileSettingService $companyProfileSettingService;

    protected ?string $previousCompanyProfileMediaUuid = null;

    public function boot(
        SettingService $settingService,
        HomeSettingService $homeSettingService,
        FooterSettingService $footerSettingService,
        CompanyProfileSettingService $companyProfileSettingService,
    ): void {
        $this->settingService = $settingService;
        $this->homeSettingService = $homeSettingService;
        $this->footerSettingService = $footerSettingService;
        $this->companyProfileSettingService = $companyProfileSettingService;
    }

    public function getTitle(): string
    {
        return 'Edit '.$this->getPageRecord()->page->getLabel();
    }

    protected function getHeaderActions(): array
    {
        return [];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $pageRecord = $this->getPageRecord();

        return match ($pageRecord->page) {
            PageKey::Home => $this->homeSettingService->getFormState($pageRecord),
            PageKey::Footer => [
                ...$this->settingService->getFormState(),
                ...$this->footerSettingService->getFormState($pageRecord),
            ],
            PageKey::CompanyProfile => $this->companyProfileSettingService->getFormState($pageRecord),
        };
    }

    protected function beforeValidate(): void
    {
        $pageRecord = $this->getPageRecord();

        if ($pageRecord->page === PageKey::CompanyProfile) {
            $this->previousCompanyProfileMediaUuid = $pageRecord->getCompanyProfileStoryMedia()?->uuid;
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        if (! $record instanceof Page) {
            throw new InvalidArgumentException('Expected record to be an instance of '.Page::class.'.');
        }

        return match ($record->page) {
            PageKey::Home => $this->homeSettingService->updateHome($record, $data),
            PageKey::Footer => $this->footerSettingService->updateSettingAndFooter($record, $data),
            PageKey::CompanyProfile => $this->companyProfileSettingService->updateCompanyProfile($record, $data),
        };
    }

    protected function afterSave(): void
    {
        $pageRecord = $this->getPageRecord();

        if ($pageRecord->page === PageKey::Home) {
            $this->homeSettingService->syncHomeHeroesSeo($pageRecord);
        }

        if ($pageRecord->page === PageKey::CompanyProfile) {
            $this->companyProfileSettingService->syncStoryImageMetadata(
                $pageRecord,
                $this->previousCompanyProfileMediaUuid,
            );
            $this->previousCompanyProfileMediaUuid = null;
        }
    }

    private function getPageRecord(): Page
    {
        $record = $this->getRecord();

        if (! $record instanceof Page) {
            throw new InvalidArgumentException('Expected record to be an instance of '.Page::class.'.');
        }

        return $record;
    }
}
