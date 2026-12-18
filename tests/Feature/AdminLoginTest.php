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

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('app.coming_soon', false);
    }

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

    public function test_valid_credentials_authenticate_user_via_admin_login(): void
    {
        $user = User::factory()->create([
            'password' => 'secret-password',
        ]);

        Filament::setCurrentPanel('admin');

        Livewire::test(Login::class)
            ->fillForm([
                'email' => $user->email,
                'password' => 'secret-password',
            ])
            ->call('authenticate')
            ->assertHasNoFormErrors()
            ->assertRedirect();

        $this->assertAuthenticatedAs($user);
    }

    public function test_invalid_credentials_reject_admin_login(): void
    {
        $user = User::factory()->create([
            'password' => 'secret-password',
        ]);

        Filament::setCurrentPanel('admin');

        Livewire::test(Login::class)
            ->fillForm([
                'email' => $user->email,
                'password' => 'wrong-password',
            ])
            ->call('authenticate')
            ->assertHasFormErrors(['email']);

        $this->assertGuest();
    }

    public function test_authenticated_user_can_access_admin_panel_on_admin_subdomain(): void
    {
        $adminDomain = (string) config('app.admin_domain');
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get("http://{$adminDomain}/");

        $response->assertOk();
    }

    public function test_authenticated_user_visiting_admin_login_redirects_to_admin_root(): void
    {
        $adminDomain = (string) config('app.admin_domain');
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get("http://{$adminDomain}/login");

        $response->assertRedirect("http://{$adminDomain}");
    }

    public function test_user_can_only_access_admin_panel(): void
    {
        $user = User::factory()->create();

        $this->assertTrue($user->canAccessPanel(Panel::make()->id('admin')));
        $this->assertFalse($user->canAccessPanel(Panel::make()->id('customer')));
    }
}
