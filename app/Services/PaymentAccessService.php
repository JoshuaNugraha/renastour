<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\CustomerLoginRedirectTarget;
use App\Enums\Gender;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class PaymentAccessService
{
    public function __construct(
        private readonly MidtransService $midtransService,
    ) {}

    public function canAccess(?User $authenticatedUser): bool
    {
        return $authenticatedUser instanceof User && $authenticatedUser->isVerifiedCustomer();
    }

    public function buildPortalLoginUrl(
        CustomerLoginRedirectTarget $redirectTarget = CustomerLoginRedirectTarget::Payment,
    ): string {
        return route('filament.customer.auth.login', [
            'redirect' => $redirectTarget->value,
        ]);
    }

    public function resolveRedirectTarget(mixed $redirectValue): ?CustomerLoginRedirectTarget
    {
        if (! is_string($redirectValue) || $redirectValue === '') {
            return null;
        }

        return CustomerLoginRedirectTarget::tryFrom($redirectValue);
    }

    public function resolveRedirectUrl(?string $redirectTargetValue): ?string
    {
        return $this->resolveRedirectTarget($redirectTargetValue)?->resolveUrl();
    }

    /**
     * @return array{
     *     name: string,
     *     email: string,
     *     phone: string,
     *     gender: string,
     *     birth_date: string,
     * }
     */
    public function resolveCustomerProfileData(User $customerUser): array
    {
        $profileRecord = DB::table('user_profiles')
            ->select(['name', 'email', 'phone', 'gender', 'birth_date'])
            ->where('user_id', $customerUser->id)
            ->first();

        $profileGender = is_object($profileRecord) && is_string($profileRecord->gender)
            ? Gender::tryFrom($profileRecord->gender)?->value ?? ''
            : '';

        return [
            'name' => is_object($profileRecord) && is_string($profileRecord->name) && trim($profileRecord->name) !== ''
                ? trim($profileRecord->name)
                : $customerUser->name,
            'email' => is_object($profileRecord) && is_string($profileRecord->email) && trim($profileRecord->email) !== ''
                ? trim($profileRecord->email)
                : $customerUser->email,
            'phone' => is_object($profileRecord) && is_string($profileRecord->phone)
                ? trim($profileRecord->phone)
                : '',
            'gender' => $profileGender,
            'birth_date' => is_object($profileRecord) && is_string($profileRecord->birth_date)
                ? trim($profileRecord->birth_date)
                : '',
        ];
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public function getGenderOptions(): array
    {
        return array_map(
            static fn (Gender $gender): array => [
                'value' => $gender->value,
                'label' => $gender->getLabel('id'),
            ],
            Gender::cases(),
        );
    }

    /**
     * @return array{
     *     canAccessPayment: bool,
     *     customerUser: ?User,
     *     customerProfile: ?array{
     *         name: string,
     *         email: string,
     *         phone: string,
     *         gender: string,
     *         birth_date: string,
     *     },
     *     genderOptions: list<array{value: string, label: string}>,
     *     portalLoginUrl: string,
     * }
     */
    public function getParticipantViewData(?User $authenticatedUser): array
    {
        return $this->buildCheckoutViewData($authenticatedUser, CustomerLoginRedirectTarget::Participants);
    }

    /**
     * @return array{
     *     canAccessPayment: bool,
     *     customerUser: ?User,
     *     customerProfile: ?array{
     *         name: string,
     *         email: string,
     *         phone: string,
     *         gender: string,
     *         birth_date: string,
     *     },
     *     genderOptions: list<array{value: string, label: string}>,
     *     portalLoginUrl: string,
     *     midtrans: array{
     *         is_configured: bool,
     *         is_production: bool,
     *         client_key: string,
     *         snap_js_url: string,
     *     },
     * }
     */
    public function getPaymentViewData(?User $authenticatedUser): array
    {
        $viewData = $this->buildCheckoutViewData($authenticatedUser, CustomerLoginRedirectTarget::Payment);
        $viewData['midtrans'] = [
            'is_configured' => $this->midtransService->isConfigured(),
            'is_production' => $this->midtransService->isProduction(),
            'client_key' => $this->midtransService->getClientKey(),
            'snap_js_url' => $this->midtransService->getSnapJsUrl(),
        ];

        return $viewData;
    }

    /**
     * @return array{
     *     canAccessPayment: bool,
     *     customerUser: ?User,
     *     customerProfile: ?array{
     *         name: string,
     *         email: string,
     *         phone: string,
     *         gender: string,
     *         birth_date: string,
     *     },
     *     genderOptions: list<array{value: string, label: string}>,
     *     portalLoginUrl: string,
     * }
     */
    private function buildCheckoutViewData(
        ?User $authenticatedUser,
        CustomerLoginRedirectTarget $redirectTarget,
    ): array {
        $canAccessPayment = $this->canAccess($authenticatedUser);

        return [
            'canAccessPayment' => $canAccessPayment,
            'customerUser' => $canAccessPayment ? $authenticatedUser : null,
            'customerProfile' => $canAccessPayment && $authenticatedUser instanceof User
                ? $this->resolveCustomerProfileData($authenticatedUser)
                : null,
            'genderOptions' => $this->getGenderOptions(),
            'portalLoginUrl' => $this->buildPortalLoginUrl($redirectTarget),
        ];
    }
}
