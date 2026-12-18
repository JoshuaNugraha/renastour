<?php

declare(strict_types=1);

namespace App\View\Composers;

use App\Services\FooterSettingService;
use App\Services\SettingService;
use Illuminate\View\View;

class VisitorSettingComposer
{
    public function __construct(
        private readonly SettingService $settingService,
        private readonly FooterSettingService $footerSettingService,
    ) {}

    public function compose(View $view): void
    {
        $viewData = $view->getData();

        if (! array_key_exists('siteSettingPayload', $viewData)) {
            $view->with('siteSettingPayload', $this->settingService->getVisitorPayload());
        }

        if (! array_key_exists('footerPayload', $viewData)) {
            $view->with('footerPayload', $this->footerSettingService->getVisitorPayload());
        }
    }
}
