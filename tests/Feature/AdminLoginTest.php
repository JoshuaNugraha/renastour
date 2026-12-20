<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Filament\Auth\Pages\Login;
use Filament\Facades\Filament;
use Filament\Panel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_visiting_admin_root_redirects_to_admin_login(): void
    {
        $adminDomain = (string) config('app.admin_domain');

        $response = $this->get("http://{$adminDomain}/");

        $response->assertRedirect("http://{$adminDomain}/login");
    }

    public function test_admin_login_page_renders_on_admin_subdomain(): void
    {
        $adminDomain = (string) config('app.admin_domain');

        $response = $this->get("http://{$adminDomain}/login");

        $response->assertOk();
        $response->assertSeeLivewire(Login::class);
    }

    public function test_admin_routes_return_404_on_main_domain(): void
    {
        $mainDomain = (string) config('app.domain');

        $this->get("http://{$mainDomain}/login")->assertNotFound();
        $this->get("http://{$mainDomain}/admin")->assertNotFound();
    }

    public function test_valid_credentials_authenticate_backoffice_user_via_admin_login(): void
    {
        $adminUser = User::factory()->admin()->create([
            'password' => 'secret-password',
        ]);

        Filament::setCurrentPanel('admin');

        Livewire::test(Login::class)
            ->fillForm([
                'email' => $adminUser->email,
                'password' => 'secret-password',
            ])
            ->call('authenticate')
            ->assertHasNoFormErrors()
            ->assertRedirect();

        $this->assertAuthenticatedAs($adminUser);
    }

    public function test_invalid_credentials_reject_admin_login(): void
    {
        $adminUser = User::factory()->admin()->create([
            'password' => 'secret-password',
        ]);

        Filament::setCurrentPanel('admin');

        Livewire::test(Login::class)
            ->fillForm([
                'email' => $adminUser->email,
                'password' => 'wrong-password',
            ])
            ->call('authenticate')
            ->assertHasFormErrors(['email']);

        $this->assertGuest();
    }

    public function test_authenticated_backoffice_user_can_access_admin_panel_on_admin_subdomain(): void
    {
        $adminDomain = (string) config('app.admin_domain');
        $adminUser = User::factory()->admin()->create();

        $response = $this->actingAs($adminUser)->get("http://{$adminDomain}/");

        $response->assertOk();
    }

    public function test_authenticated_backoffice_user_visiting_admin_login_redirects_to_admin_root(): void
    {
        $adminDomain = (string) config('app.admin_domain');
        $adminUser = User::factory()->admin()->create();

        $response = $this->actingAs($adminUser)->get("http://{$adminDomain}/login");

        $response->assertRedirect("http://{$adminDomain}");
    }

    public function test_customer_cannot_access_admin_panel(): void
    {
        $adminDomain = (string) config('app.admin_domain');
        $customerUser = User::factory()->customer()->create();

        $response = $this->actingAs($customerUser)->get("http://{$adminDomain}/");

        $response->assertForbidden();
    }

    public function test_panel_access_matches_user_roles(): void
    {
        $backofficeUser = User::factory()->admin()->create();
        $customerUser = User::factory()->customer()->create();
        $userWithoutRole = User::factory()->create();

        $adminPanel = Panel::make()->id('admin');
        $customerPanel = Panel::make()->id('customer');

        $this->assertTrue($backofficeUser->canAccessPanel($adminPanel));
        $this->assertFalse($backofficeUser->canAccessPanel($customerPanel));

        $this->assertFalse($customerUser->canAccessPanel($adminPanel));
        $this->assertTrue($customerUser->canAccessPanel($customerPanel));

        $this->assertFalse($userWithoutRole->canAccessPanel($adminPanel));
        $this->assertFalse($userWithoutRole->canAccessPanel($customerPanel));
    }
}
