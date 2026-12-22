<?php

declare(strict_types=1);

namespace App\View\Composers;

use App\Models\User;
use App\Services\FooterSettingService;
use App\Services\PaymentAccessService;
use App\Services\SettingService;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class VisitorSettingComposer
{
    public function __construct(
        private readonly SettingService $settingService,
        private readonly FooterSettingService $footerSettingService,
        private readonly PaymentAccessService $paymentAccessService,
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

        if (! array_key_exists('visitorAuthPayload', $viewData)) {
            $authenticatedUser = Auth::user();
            $isCustomerAuthenticated = $this->paymentAccessService->canAccess(
                $authenticatedUser instanceof User ? $authenticatedUser : null,
            );

            $view->with('visitorAuthPayload', [
                'is_customer_authenticated' => $isCustomerAuthenticated,
            ]);
        }
    }
}
