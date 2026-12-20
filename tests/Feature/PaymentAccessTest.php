<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Auth\DomainSessionGuard;
use App\Enums\Gender;
use App\Filament\Customer\Pages\Auth\Login;
use App\Models\User;
use App\Services\DomainSessionService;
use App\Services\PaymentAccessService;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Filament\Facades\Filament;
use Illuminate\Cookie\CookieJar;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Session\SessionManager;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpFoundation\Cookie;
use Tests\TestCase;

class PaymentAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_visiting_participants_sees_non_closable_login_modal_without_participants_form(): void
    {
        $mainDomain = (string) config('app.domain');
        $portalDomain = (string) config('app.portal_domain');

        $response = $this->get("http://{$mainDomain}/participants");

        $response->assertOk();
        $response->assertSee('id="v5-pay-auth-modal"', false);
        $response->assertSee('data-closable="false"', false);
        $response->assertSee('Anda harus login dulu', false);
        $response->assertSee('Login ke Customer Portal', false);
        $response->assertSee("href=\"http://{$portalDomain}/login?redirect=participants\"", false);
        $response->assertDontSee('id="v5-participants-form"', false);
        $response->assertDontSee('id="v5-participants-section"', false);
        $response->assertDontSee('id="v5-s-title"', false);
        $response->assertDontSee('Gunakan data saya', false);
        $response->assertDontSee('aria-label="Tutup"', false);
    }

    #[DataProvider('unauthorizedPaymentUserProvider')]
    public function test_unauthorized_users_visiting_participants_see_non_closable_login_modal(string $userType): void
    {
        $mainDomain = (string) config('app.domain');
        $portalDomain = (string) config('app.portal_domain');
        $user = match ($userType) {
            'unverifiedCustomer' => User::factory()->customer()->unverified()->create(),
            'superAdmin' => User::factory()->superAdmin()->create(),
            'admin' => User::factory()->admin()->create(),
            'employee' => User::factory()->employee()->create(),
            default => User::factory()->create(),
        };

        $response = $this->actingAs($user)->get("http://{$mainDomain}/participants");

        $response->assertOk();
        $response->assertSee('id="v5-pay-auth-modal"', false);
        $response->assertSee('data-closable="false"', false);
        $response->assertSee('Anda harus login dulu', false);
        $response->assertSee("href=\"http://{$portalDomain}/login?redirect=participants\"", false);
        $response->assertDontSee('id="v5-participants-form"', false);
        $response->assertDontSee('id="v5-participants-section"', false);
    }

    public function test_tour_detail_proceeds_to_participants_page_before_payment(): void
    {
        $mainDomain = (string) config('app.domain');

        $response = $this->get("http://{$mainDomain}/tour-detail");

        $response->assertOk();
        $response->assertSee('Lanjut ke Info Peserta', false);
        $response->assertSee('window.RENAS_ROUTES.participants', false);
        $response->assertSee(json_encode("http://{$mainDomain}/participants"), false);
    }

    public function test_guest_visiting_payment_sees_non_closable_login_modal_without_payment_form(): void
    {
        $mainDomain = (string) config('app.domain');
        $portalDomain = (string) config('app.portal_domain');

        $response = $this->get("http://{$mainDomain}/payment");

        $response->assertOk();
        $response->assertSee('id="v5-pay-auth-modal"', false);
        $response->assertSee('data-closable="false"', false);
        $response->assertSee('Anda harus login dulu', false);
        $response->assertSee('Login ke Customer Portal', false);
        $response->assertSee("href=\"http://{$portalDomain}/login?redirect=payment\"", false);
        $response->assertDontSee('id="v5-pay-form"', false);
        $response->assertDontSee('id="v5-participants-section"', false);
        $response->assertDontSee('Gunakan data saya', false);
        $response->assertDontSee('id="v5-pay-modal"', false);
        $response->assertDontSee('aria-label="Tutup"', false);
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function unauthorizedPaymentUserProvider(): array
    {
        return [
            'unverified customer' => ['unverifiedCustomer'],
            'super admin' => ['superAdmin'],
            'admin' => ['admin'],
            'employee' => ['employee'],
            'user without role' => ['withoutRole'],
        ];
    }

    #[DataProvider('unauthorizedPaymentUserProvider')]
    public function test_unauthorized_users_visiting_payment_see_non_closable_login_modal(string $userType): void
    {
        $mainDomain = (string) config('app.domain');
        $user = match ($userType) {
            'unverifiedCustomer' => User::factory()->customer()->unverified()->create(),
            'superAdmin' => User::factory()->superAdmin()->create(),
            'admin' => User::factory()->admin()->create(),
            'employee' => User::factory()->employee()->create(),
            default => User::factory()->create(),
        };

        $response = $this->actingAs($user)->get("http://{$mainDomain}/payment");

        $response->assertOk();
        $response->assertSee('id="v5-pay-auth-modal"', false);
        $response->assertSee('data-closable="false"', false);
        $response->assertSee('Anda harus login dulu', false);
        $response->assertDontSee('id="v5-pay-form"', false);
    }

    public function test_authenticated_verified_customer_can_access_payment_form_without_login_modal(): void
    {
        $mainDomain = (string) config('app.domain');
        $customerUser = User::factory()->customer()->create([
            'name' => 'Rina Kartika Sari',
            'email' => 'rina@example.com',
        ]);

        $response = $this->actingAs($customerUser)->get("http://{$mainDomain}/payment");

        $response->assertOk();
        $response->assertSee('id="v5-pay-form"', false);
        $response->assertSee('id="v5-pay-review-section"', false);
        $response->assertSee('Ringkasan Info Pemesan &amp; Peserta', false);
        $response->assertSee("href=\"http://{$mainDomain}/participants?edit=1\"", false);
        $response->assertSee('Konfirmasi &amp; Bayar', false);
        $response->assertDontSee('id="v5-participants-form"', false);
        $response->assertDontSee('id="v5-pay-auth-modal"', false);
        $response->assertDontSee('Anda harus login dulu', false);
    }

    public function test_participants_page_inputs_are_empty_by_default_and_include_use_my_data_buttons(): void
    {
        $mainDomain = (string) config('app.domain');
        $customerUser = User::factory()->customer()->create([
            'name' => 'Rina Kartika Sari',
            'email' => 'rina@example.com',
        ]);

        DB::table('user_profiles')->insert([
            'user_id' => $customerUser->id,
            'name' => 'Rina Kartika Sari',
            'email' => 'rina@example.com',
            'phone' => '081234567890',
            'gender' => Gender::Female->value,
            'birth_date' => '1994-05-12',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->actingAs($customerUser)->get("http://{$mainDomain}/participants");

        $response->assertOk();
        $response->assertSee('id="v5-participants-form"', false);
        $response->assertSee('id="v5-participants-section"', false);
        $response->assertSee('Data Peserta', false);
        $response->assertSee('Lanjut ke Pembayaran', false);
        $response->assertSee('value="Rina Kartika Sari"', false);
        $response->assertSee('value="rina@example.com"', false);
        $response->assertSee('Laki-laki', false);
        $response->assertSee('Perempuan', false);
        $response->assertSee('081234567890', false);
        $response->assertSee('1994-05-12', false);
        $response->assertDontSee('id="v5-pay-auth-modal"', false);

        $domDocument = new DOMDocument;
        libxml_use_internal_errors(true);
        $domDocument->loadHTML($response->getContent());
        libxml_clear_errors();

        $xpath = new DOMXPath($domDocument);
        $participantCards = $xpath->query('//*[@data-participant-card]');

        $this->assertNotFalse($participantCards);
        $this->assertSame(2, $participantCards->length);

        foreach ($participantCards as $participantCard) {
            $useMyDataButtons = $xpath->query('.//button[@data-action="use-my-data"]', $participantCard);
            $this->assertNotFalse($useMyDataButtons);
            $this->assertSame(1, $useMyDataButtons->length);

            $participantInputs = $xpath->query('.//input[@data-participant-field]', $participantCard);
            $this->assertNotFalse($participantInputs);
            $this->assertSame(4, $participantInputs->length);

            foreach ($participantInputs as $participantInput) {
                $this->assertInstanceOf(DOMElement::class, $participantInput);
                $this->assertSame('', $participantInput->getAttribute('value'));
            }

            $selectedGenderOptions = $xpath->query('.//select[@data-participant-field="gender"]/option[@selected]', $participantCard);
            $this->assertNotFalse($selectedGenderOptions);
            $this->assertSame(1, $selectedGenderOptions->length);

            $selectedGenderOption = $selectedGenderOptions->item(0);
            $this->assertInstanceOf(DOMElement::class, $selectedGenderOption);
            $this->assertSame('', $selectedGenderOption->getAttribute('value'));
        }
    }

    public function test_payment_access_service_resolves_customer_profile_with_and_without_profile_record(): void
    {
        $paymentAccessService = app(PaymentAccessService::class);
        $customerWithoutProfile = User::factory()->customer()->create([
            'name' => 'Budi Santoso',
            'email' => 'budi@example.com',
        ]);
        $customerWithProfile = User::factory()->customer()->create([
            'name' => 'Akun Lama',
            'email' => 'siti@example.com',
        ]);

        DB::table('user_profiles')->insert([
            'user_id' => $customerWithProfile->id,
            'name' => 'Siti Rahmawati',
            'email' => 'siti@example.com',
            'phone' => '081299998888',
            'gender' => Gender::Female->value,
            'birth_date' => '1992-08-20',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $fallbackProfile = $paymentAccessService->resolveCustomerProfileData($customerWithoutProfile);
        $hydratedProfile = $paymentAccessService->resolveCustomerProfileData($customerWithProfile);

        $this->assertSame([
            'name' => 'Budi Santoso',
            'email' => 'budi@example.com',
            'phone' => '',
            'gender' => '',
            'birth_date' => '',
        ], $fallbackProfile);

        $this->assertSame([
            'name' => 'Siti Rahmawati',
            'email' => 'siti@example.com',
            'phone' => '081299998888',
            'gender' => 'FEMALE',
            'birth_date' => '1992-08-20',
        ], $hydratedProfile);
    }

    public function test_customer_logging_in_via_portal_with_participants_redirect_returns_to_participants_page(): void
    {
        $mainDomain = (string) config('app.domain');
        $customerUser = User::factory()->customer()->create([
            'password' => 'SecretPass123',
        ]);

        Filament::setCurrentPanel('customer');

        Livewire::withQueryParams(['redirect' => 'participants'])
            ->test(Login::class)
            ->assertSet('redirectTarget', 'participants')
            ->fillForm([
                'email' => $customerUser->email,
                'password' => 'SecretPass123',
            ])
            ->call('authenticate')
            ->assertHasNoFormErrors()
            ->assertRedirect("http://{$mainDomain}/participants");

        $this->assertAuthenticatedAs($customerUser);
    }

    public function test_customer_logging_in_via_portal_with_payment_redirect_returns_to_payment_page(): void
    {
        $mainDomain = (string) config('app.domain');
        $customerUser = User::factory()->customer()->create([
            'password' => 'SecretPass123',
        ]);

        Filament::setCurrentPanel('customer');

        Livewire::withQueryParams(['redirect' => 'payment'])
            ->test(Login::class)
            ->assertSet('redirectTarget', 'payment')
            ->fillForm([
                'email' => $customerUser->email,
                'password' => 'SecretPass123',
            ])
            ->call('authenticate')
            ->assertHasNoFormErrors()
            ->assertRedirect("http://{$mainDomain}/payment");

        $this->assertAuthenticatedAs($customerUser);
    }

    public function test_customer_logging_in_via_portal_ignores_unknown_redirect_target(): void
    {
        $customerUser = User::factory()->customer()->create([
            'password' => 'SecretPass123',
        ]);

        Filament::setCurrentPanel('customer');

        $defaultPanelUrl = (string) Filament::getUrl();

        Livewire::withQueryParams(['redirect' => 'https://evil.example/steal'])
            ->test(Login::class)
            ->assertSet('redirectTarget', null)
            ->fillForm([
                'email' => $customerUser->email,
                'password' => 'SecretPass123',
            ])
            ->call('authenticate')
            ->assertHasNoFormErrors()
            ->assertRedirect($defaultPanelUrl);

        $this->assertAuthenticatedAs($customerUser);
    }

    public function test_authenticated_verified_customer_visiting_portal_login_with_participants_redirect_returns_to_participants(): void
    {
        $mainDomain = (string) config('app.domain');
        $portalDomain = (string) config('app.portal_domain');
        $customerUser = User::factory()->customer()->create();

        $response = $this->actingAs($customerUser)->get("http://{$portalDomain}/login?redirect=participants");

        $response->assertRedirect("http://{$mainDomain}/participants");
    }

    public function test_authenticated_verified_customer_visiting_portal_login_with_payment_redirect_returns_to_payment(): void
    {
        $mainDomain = (string) config('app.domain');
        $portalDomain = (string) config('app.portal_domain');
        $customerUser = User::factory()->customer()->create();

        $response = $this->actingAs($customerUser)->get("http://{$portalDomain}/login?redirect=payment");

        $response->assertRedirect("http://{$mainDomain}/payment");
    }

    public function test_authenticated_verified_customer_visiting_portal_login_ignores_unknown_redirect_target(): void
    {
        $portalDomain = (string) config('app.portal_domain');
        $customerUser = User::factory()->customer()->create();

        $response = $this->actingAs($customerUser)->get("http://{$portalDomain}/login?redirect=https://evil.example/steal");

        $response->assertRedirect("http://{$portalDomain}");
    }

    public function test_authenticated_backoffice_user_visiting_portal_login_sees_login_form(): void
    {
        $portalDomain = (string) config('app.portal_domain');
        $adminUser = User::factory()->admin()->create();

        $response = $this->actingAs($adminUser)->get("http://{$portalDomain}/login?redirect=payment");

        $response->assertOk();
        $response->assertSeeLivewire(Login::class);
    }

    public function test_session_cookie_domain_supports_shared_subdomains_for_main_and_portal_hosts(): void
    {
        $mainDomain = (string) config('app.domain');

        if (! str_contains($mainDomain, '.') || filter_var($mainDomain, FILTER_VALIDATE_IP) !== false) {
            $this->assertNull(config('session.customer_domain'));

            return;
        }

        $rootDomain = (string) preg_replace('/^www\./i', '', $mainDomain);

        $this->assertSame(".{$rootDomain}", config('session.customer_domain'));
    }

    public function test_admin_and_customer_domains_set_isolated_session_cookies(): void
    {
        $mainDomain = (string) config('app.domain');
        $portalDomain = (string) config('app.portal_domain');
        $adminDomain = (string) config('app.admin_domain');
        $expectedCustomerDomain = (str_contains($mainDomain, '.') && filter_var($mainDomain, FILTER_VALIDATE_IP) === false)
            ? '.'.preg_replace('/^www\./i', '', $mainDomain)
            : null;

        $adminResponse = $this->get("http://{$adminDomain}/login");
        $portalResponse = $this->get("http://{$portalDomain}/login");
        $paymentResponse = $this->get("http://{$mainDomain}/payment");

        $adminCookie = $this->findResponseCookie($adminResponse->headers->getCookies(), (string) config('session.admin_cookie'));
        $portalCookie = $this->findResponseCookie($portalResponse->headers->getCookies(), (string) config('session.customer_cookie'));
        $paymentCookie = $this->findResponseCookie($paymentResponse->headers->getCookies(), (string) config('session.customer_cookie'));

        $this->assertNotNull($adminCookie);
        $this->assertNull($adminCookie->getDomain());

        $this->assertNotNull($portalCookie);
        $this->assertSame($expectedCustomerDomain, $portalCookie->getDomain());

        $this->assertNotNull($paymentCookie);
        $this->assertSame($expectedCustomerDomain, $paymentCookie->getDomain());
        $this->assertNotSame($adminCookie->getName(), $portalCookie->getName());
    }

    public function test_admin_and_customer_sessions_do_not_collide_and_legacy_host_cookie_is_ignored(): void
    {
        $mainDomain = (string) config('app.domain');
        $adminDomain = (string) config('app.admin_domain');

        config()->set('session.driver', 'database');
        app(SessionManager::class)->forgetDrivers();

        $adminUser = User::factory()->superAdmin()->create();
        $customerUser = User::factory()->customer()->create([
            'name' => 'Customer Aktif',
            'email' => 'aktif@example.com',
        ]);

        $webGuard = Auth::guard('web');
        $this->assertInstanceOf(DomainSessionGuard::class, $webGuard);
        $guardSessionKey = $webGuard->getName();

        $adminSessionId = Str::random(40);
        $customerSessionId = Str::random(40);
        $legacyGuestSessionId = Str::random(40);

        $this->insertDatabaseSession($adminSessionId, $adminUser->id, [
            '_token' => Str::random(40),
            $guardSessionKey => $adminUser->id,
        ]);
        $this->insertDatabaseSession($customerSessionId, $customerUser->id, [
            '_token' => Str::random(40),
            $guardSessionKey => $customerUser->id,
        ]);
        $this->insertDatabaseSession($legacyGuestSessionId, null, [
            '_token' => Str::random(40),
        ]);

        $adminCookieName = (string) config('session.admin_cookie');
        $customerCookieName = (string) config('session.customer_cookie');

        Auth::forgetGuards();

        // Customer visits /participants and /payment while legacy renastour-session guest cookie and admin cookie are present.
        $participantsResponse = $this->withCookies([
            'renastour-session' => $legacyGuestSessionId,
            $adminCookieName => $adminSessionId,
            $customerCookieName => $customerSessionId,
        ])->get("http://{$mainDomain}/participants");

        $participantsResponse->assertOk();
        $participantsResponse->assertSee('id="v5-participants-form"', false);
        $participantsResponse->assertSee('value="Customer Aktif"', false);
        $participantsResponse->assertDontSee('id="v5-pay-auth-modal"', false);

        Auth::forgetGuards();

        $paymentResponse = $this->withCookies([
            'renastour-session' => $legacyGuestSessionId,
            $adminCookieName => $adminSessionId,
            $customerCookieName => $customerSessionId,
        ])->get("http://{$mainDomain}/payment");

        $paymentResponse->assertOk();
        $paymentResponse->assertSee('id="v5-pay-form"', false);
        $paymentResponse->assertSee('Customer Aktif', false);
        $paymentResponse->assertDontSee('id="v5-pay-auth-modal"', false);

        Auth::forgetGuards();

        // Admin opens admin subdomain while customer cookie (.renastour.test) is also sent by the browser.
        $adminResponse = $this->withCookies([
            $adminCookieName => $adminSessionId,
            $customerCookieName => $customerSessionId,
        ])->get("http://{$adminDomain}/");

        $adminResponse->assertOk();
    }

    public function test_customer_session_cookie_does_not_leak_into_admin_subdomain(): void
    {
        $adminDomain = (string) config('app.admin_domain');

        config()->set('session.driver', 'database');
        app(SessionManager::class)->forgetDrivers();

        $customerUser = User::factory()->customer()->create();

        /** @var DomainSessionGuard $webGuard */
        $webGuard = Auth::guard('web');
        $customerSessionId = Str::random(40);

        $this->insertDatabaseSession($customerSessionId, $customerUser->id, [
            '_token' => Str::random(40),
            $webGuard->getName() => $customerUser->id,
        ]);

        Auth::forgetGuards();

        $response = $this->withCookies([
            (string) config('session.customer_cookie') => $customerSessionId,
        ])->get("http://{$adminDomain}/");

        $response->assertRedirect("http://{$adminDomain}/login");
    }

    public function test_admin_and_customer_remember_me_cookies_use_distinct_names(): void
    {
        $domainSessionService = app(DomainSessionService::class);
        $sessionManager = app(SessionManager::class);
        $cookieJar = app(CookieJar::class);

        $mainDomain = (string) config('app.domain');
        $portalDomain = (string) config('app.portal_domain');
        $adminDomain = (string) config('app.admin_domain');

        /** @var DomainSessionGuard $webGuard */
        $webGuard = Auth::guard('web');

        $domainSessionService->applyForHost($adminDomain, $sessionManager, $cookieJar);
        $adminRecallerName = $webGuard->getRecallerName();

        $domainSessionService->applyForHost($portalDomain, $sessionManager, $cookieJar);
        $portalRecallerName = $webGuard->getRecallerName();

        $domainSessionService->applyForHost($mainDomain, $sessionManager, $cookieJar);
        $mainRecallerName = $webGuard->getRecallerName();

        $this->assertSame($portalRecallerName, $mainRecallerName);
        $this->assertNotSame($adminRecallerName, $portalRecallerName);
    }

    /**
     * @param  array<int, Cookie>  $cookies
     */
    private function findResponseCookie(array $cookies, string $cookieName): ?Cookie
    {
        foreach ($cookies as $cookie) {
            if ($cookie->getName() === $cookieName) {
                return $cookie;
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $sessionData
     */
    private function insertDatabaseSession(string $sessionId, ?int $userId, array $sessionData): void
    {
        $serializedPayload = config('session.serialization') === 'json'
            ? (string) json_encode($sessionData)
            : serialize($sessionData);

        DB::table((string) config('session.table', 'sessions'))->insert([
            'id' => $sessionId,
            'user_id' => $userId,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'PHPUnit',
            'payload' => base64_encode($serializedPayload),
            'last_activity' => time(),
        ]);
    }
}
