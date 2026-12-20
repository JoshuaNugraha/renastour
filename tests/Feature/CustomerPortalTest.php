<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Filament\Customer\Pages\Auth\Login;
use App\Filament\Customer\Pages\Auth\Register;
use App\Models\User;
use App\Notifications\VerifyCustomerEmail;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Tests\TestCase;

class CustomerPortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_visiting_portal_root_redirects_to_portal_login(): void
    {
        $portalDomain = (string) config('app.portal_domain');

        $response = $this->get("http://{$portalDomain}/");

        $response->assertRedirect("http://{$portalDomain}/login");
    }

    public function test_portal_login_page_renders_on_portal_subdomain(): void
    {
        $portalDomain = (string) config('app.portal_domain');

        $response = $this->get("http://{$portalDomain}/login");

        $response->assertOk();
        $response->assertSeeLivewire(Login::class);
        $response->assertSee('rt-portal-brand', false);
        $response->assertSee('rt-portal-accent-line', false);
        $response->assertSee('Kembali ke Beranda Renas Tour', false);
    }

    public function test_portal_routes_return_404_on_main_domain(): void
    {
        $mainDomain = (string) config('app.domain');

        $this->get("http://{$mainDomain}/customer")->assertNotFound();
    }

    public function test_valid_verified_customer_credentials_authenticate_via_portal_login(): void
    {
        $customerUser = User::factory()->customer()->create([
            'password' => 'secret-password',
        ]);

        Filament::setCurrentPanel('customer');

        Livewire::test(Login::class)
            ->fillForm([
                'email' => $customerUser->email,
                'password' => 'secret-password',
            ])
            ->call('authenticate')
            ->assertHasNoFormErrors()
            ->assertRedirect();

        $this->assertAuthenticatedAs($customerUser);
    }

    public function test_backoffice_user_cannot_authenticate_via_portal_login(): void
    {
        $adminUser = User::factory()->admin()->create([
            'password' => 'secret-password',
        ]);

        Filament::setCurrentPanel('customer');

        Livewire::test(Login::class)
            ->fillForm([
                'email' => $adminUser->email,
                'password' => 'secret-password',
            ])
            ->call('authenticate')
            ->assertHasFormErrors(['email']);

        $this->assertGuest();
    }

    public function test_authenticated_verified_customer_can_access_portal_without_navigation_menu(): void
    {
        $portalDomain = (string) config('app.portal_domain');
        $customerUser = User::factory()->customer()->create();

        $response = $this->actingAs($customerUser)->get("http://{$portalDomain}/");

        $response->assertOk();
        $this->assertFalse(Filament::getPanel('customer')->hasNavigation());
    }

    public function test_unverified_customer_cannot_access_portal(): void
    {
        $portalDomain = (string) config('app.portal_domain');
        $unverifiedCustomer = User::factory()->customer()->unverified()->create();

        $response = $this->actingAs($unverifiedCustomer)->get("http://{$portalDomain}/");

        $response->assertForbidden();
    }

    public function test_authenticated_backoffice_user_cannot_access_portal(): void
    {
        $portalDomain = (string) config('app.portal_domain');
        $adminUser = User::factory()->admin()->create();

        $response = $this->actingAs($adminUser)->get("http://{$portalDomain}/");

        $response->assertForbidden();
    }

    public function test_portal_register_page_renders_on_portal_subdomain(): void
    {
        $portalDomain = (string) config('app.portal_domain');

        $response = $this->get("http://{$portalDomain}/register");

        $response->assertOk();
        $response->assertSeeLivewire(Register::class);
        $response->assertSee('rt-portal-brand', false);
        $response->assertSee('rt-portal-accent-line', false);
        $response->assertSee('Kembali ke Beranda Renas Tour', false);
    }

    public function test_guest_registration_sends_verification_email_and_requires_verification_before_login(): void
    {
        Notification::fake();

        $portalDomain = (string) config('app.portal_domain');
        $adminDomain = (string) config('app.admin_domain');

        Filament::setCurrentPanel('customer');

        Livewire::test(Register::class)
            ->fillForm([
                'name' => 'Budi Santoso',
                'email' => 'budi@example.com',
                'password' => 'SecretPassword123!',
                'passwordConfirmation' => 'SecretPassword123!',
            ])
            ->call('register')
            ->assertHasNoFormErrors()
            ->assertRedirect(route('filament.customer.auth.login'));

        $registeredCustomer = User::query()->where('email', 'budi@example.com')->first();

        $this->assertNotNull($registeredCustomer);
        $this->assertTrue($registeredCustomer->isCustomer());
        $this->assertFalse($registeredCustomer->hasBackofficeRole());
        $this->assertFalse($registeredCustomer->hasVerifiedEmail());
        $this->assertGuest();

        $verificationUrl = '';

        Notification::assertSentTo(
            $registeredCustomer,
            VerifyCustomerEmail::class,
            function (VerifyCustomerEmail $notification) use ($registeredCustomer, &$verificationUrl): bool {
                $mailMessage = $notification->toMail($registeredCustomer);
                $renderedEmail = view($mailMessage->view, $mailMessage->viewData)->render();
                $verificationUrl = (string) $mailMessage->viewData['verificationUrl'];

                return $mailMessage->subject === 'Verifikasi Email Akun Renas Tour'
                    && str_contains($renderedEmail, 'Budi Santoso')
                    && str_contains($renderedEmail, 'Verifikasi Email Saya')
                    && str_contains($verificationUrl, '/email/verify/');
            },
        );

        // Unverified customer cannot log in yet.
        Livewire::test(Login::class)
            ->fillForm([
                'email' => 'budi@example.com',
                'password' => 'SecretPassword123!',
            ])
            ->call('authenticate')
            ->assertHasFormErrors(['email']);

        $this->assertGuest();

        // Clicking signed verification URL verifies the account.
        $this->get($verificationUrl)
            ->assertRedirect(route('filament.customer.auth.login'));

        $this->assertTrue($registeredCustomer->fresh()->hasVerifiedEmail());

        // Verified customer can now log in and access portal only.
        Livewire::test(Login::class)
            ->fillForm([
                'email' => 'budi@example.com',
                'password' => 'SecretPassword123!',
            ])
            ->call('authenticate')
            ->assertHasNoFormErrors()
            ->assertRedirect();

        $this->assertAuthenticatedAs($registeredCustomer);
        $this->get("http://{$portalDomain}/")->assertOk();
        $this->get("http://{$adminDomain}/")->assertForbidden();
    }

    public function test_invalid_or_unsigned_verification_link_is_rejected(): void
    {
        $portalDomain = (string) config('app.portal_domain');
        $unverifiedCustomer = User::factory()->customer()->unverified()->create();

        // Unsigned URL is rejected.
        $this->get("http://{$portalDomain}/email/verify/{$unverifiedCustomer->id}/invalid-hash")
            ->assertForbidden();

        // Signed URL with mismatched hash is rejected.
        $mismatchedHashUrl = URL::temporarySignedRoute(
            'portal.verification.verify',
            now()->addMinutes(60),
            [
                'id' => $unverifiedCustomer->id,
                'hash' => sha1('wrong@example.com'),
            ],
        );

        $this->get($mismatchedHashUrl)->assertForbidden();
        $this->assertFalse($unverifiedCustomer->fresh()->hasVerifiedEmail());
    }

    public function test_registration_rejects_duplicate_email(): void
    {
        User::factory()->customer()->create([
            'email' => 'existing@example.com',
        ]);

        Filament::setCurrentPanel('customer');

        Livewire::test(Register::class)
            ->fillForm([
                'name' => 'Duplicate Customer',
                'email' => 'existing@example.com',
                'password' => 'SecretPassword123!',
                'passwordConfirmation' => 'SecretPassword123!',
            ])
            ->call('register')
            ->assertHasFormErrors(['email' => 'unique']);

        $this->assertGuest();
    }
}
