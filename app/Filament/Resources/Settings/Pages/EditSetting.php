<?php

declare(strict_types=1);

namespace App\Filament\Resources\Settings\Pages;

use App\Enums\PageKey;
use App\Filament\Resources\Settings\SettingResource;
use App\Models\Page;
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

    public function boot(
        SettingService $settingService,
        HomeSettingService $homeSettingService,
        FooterSettingService $footerSettingService,
    ): void {
        $this->settingService = $settingService;
        $this->homeSettingService = $homeSettingService;
        $this->footerSettingService = $footerSettingService;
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
        };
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
        };
    }

    protected function afterSave(): void
    {
        $pageRecord = $this->getPageRecord();

        if ($pageRecord->page === PageKey::Home) {
            $this->homeSettingService->syncHomeHeroesSeo($pageRecord);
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
