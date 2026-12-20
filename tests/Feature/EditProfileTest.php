<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Filament\Pages\Auth\EditProfile;
use App\Filament\Widgets\ChangePasswordWidget;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class EditProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_visiting_profile_pages_are_redirected_to_panel_login(): void
    {
        $adminDomain = (string) config('app.admin_domain');
        $portalDomain = (string) config('app.portal_domain');

        $this->get("http://{$adminDomain}/profile")
            ->assertRedirect("http://{$adminDomain}/login");

        $this->get("http://{$portalDomain}/profile")
            ->assertRedirect("http://{$portalDomain}/login");
    }

    public function test_profile_pages_enforce_panel_authorization_boundaries(): void
    {
        $adminDomain = (string) config('app.admin_domain');
        $portalDomain = (string) config('app.portal_domain');

        $customerUser = User::factory()->customer()->create();
        $unverifiedCustomer = User::factory()->customer()->unverified()->create();
        $adminUser = User::factory()->admin()->create();

        $this->actingAs($customerUser)
            ->get("http://{$adminDomain}/profile")
            ->assertForbidden();

        $this->actingAs($unverifiedCustomer)
            ->get("http://{$portalDomain}/profile")
            ->assertForbidden();

        $this->actingAs($adminUser)
            ->get("http://{$portalDomain}/profile")
            ->assertForbidden();
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function authorizedPanelUserProvider(): array
    {
        return [
            'super admin on admin panel' => ['admin', 'superAdmin'],
            'admin on admin panel' => ['admin', 'admin'],
            'employee on admin panel' => ['admin', 'employee'],
            'verified customer on portal panel' => ['customer', 'customer'],
        ];
    }

    #[DataProvider('authorizedPanelUserProvider')]
    public function test_dashboard_renders_change_password_card_linking_to_edit_profile(string $panelId, string $factoryState): void
    {
        $domain = $panelId === 'admin'
            ? (string) config('app.admin_domain')
            : (string) config('app.portal_domain');

        /** @var User $user */
        $user = User::factory()->{$factoryState}()->create();

        $response = $this->actingAs($user)->get("http://{$domain}/");

        $response->assertOk();
        $response->assertSeeLivewire(ChangePasswordWidget::class);
        $response->assertSee('Ganti Password', false);
        $response->assertSee("http://{$domain}/profile", false);
    }

    #[DataProvider('authorizedPanelUserProvider')]
    public function test_authorized_users_can_view_edit_profile_and_update_name_without_changing_email_or_password(
        string $panelId,
        string $factoryState,
    ): void {
        $domain = $panelId === 'admin'
            ? (string) config('app.admin_domain')
            : (string) config('app.portal_domain');

        /** @var User $user */
        $user = User::factory()->{$factoryState}()->create([
            'name' => 'Nama Lama',
            'email' => "original-{$factoryState}@example.com",
            'password' => 'OldPass123',
        ]);

        $originalEmailVerifiedAt = $user->email_verified_at?->toDateTimeString();

        $this->actingAs($user);

        $this->get("http://{$domain}/profile")
            ->assertOk()
            ->assertSeeLivewire(EditProfile::class)
            ->assertSee('Edit Profil', false);

        Filament::setCurrentPanel($panelId);

        Livewire::test(EditProfile::class)
            ->assertSchemaComponentExists('email', checkComponentUsing: fn ($component): bool => $component->isDisabled())
            ->assertSchemaStateSet([
                'name' => 'Nama Lama',
                'email' => "original-{$factoryState}@example.com",
            ])
            ->set('data.email', 'tampered@example.com')
            ->fillForm([
                'name' => 'Nama Baru',
                'password' => null,
            ])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertNotified('Profil berhasil diperbarui');

        $user->refresh();

        $this->assertSame('Nama Baru', $user->name);
        $this->assertSame("original-{$factoryState}@example.com", $user->email);
        $this->assertSame($originalEmailVerifiedAt, $user->email_verified_at?->toDateTimeString());
        $this->assertTrue(Hash::check('OldPass123', $user->password));
    }

    #[DataProvider('authorizedPanelUserProvider')]
    public function test_authorized_users_can_change_password_with_current_password_and_email_remains_locked(
        string $panelId,
        string $factoryState,
    ): void {
        /** @var User $user */
        $user = User::factory()->{$factoryState}()->create([
            'name' => 'Pengguna Awal',
            'email' => "locked-{$factoryState}@example.com",
            'password' => 'OldPass123',
        ]);

        $this->actingAs($user);
        Filament::setCurrentPanel($panelId);

        Livewire::test(EditProfile::class)
            ->set('data.email', 'hacker@example.com')
            ->fillForm([
                'name' => 'Pengguna Diperbarui',
                'password' => 'NewPass456',
                'passwordConfirmation' => 'NewPass456',
                'currentPassword' => 'OldPass123',
            ])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertNotified('Profil berhasil diperbarui');

        $user->refresh();

        $this->assertSame('Pengguna Diperbarui', $user->name);
        $this->assertSame("locked-{$factoryState}@example.com", $user->email);
        $this->assertTrue(Hash::check('NewPass456', $user->password));
        $this->assertFalse(Hash::check('OldPass123', $user->password));
    }

    public function test_changing_password_requires_matching_current_password_and_confirmation(): void
    {
        $user = User::factory()->admin()->create([
            'password' => 'OldPass123',
        ]);

        $this->actingAs($user);
        Filament::setCurrentPanel('admin');

        Livewire::test(EditProfile::class)
            ->fillForm([
                'name' => $user->name,
                'password' => 'NewPass456',
                'passwordConfirmation' => 'Different456',
                'currentPassword' => 'WrongPass999',
            ])
            ->call('save')
            ->assertHasFormErrors([
                'password' => 'same',
                'currentPassword',
            ])
            ->assertNotNotified();

        $this->assertTrue(Hash::check('OldPass123', $user->fresh()->password));
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function invalidPasswordProvider(): array
    {
        return [
            'too short' => ['Ab12345'],
            'too long' => ['Abcdefgh123456789'],
            'missing uppercase' => ['lowercase123'],
            'missing lowercase' => ['UPPERCASE123'],
            'missing number' => ['NoNumbersHere'],
        ];
    }

    #[DataProvider('invalidPasswordProvider')]
    public function test_edit_profile_enforces_password_rules(string $invalidPassword): void
    {
        $customerUser = User::factory()->customer()->create([
            'password' => 'OldPass123',
        ]);

        $this->actingAs($customerUser);
        Filament::setCurrentPanel('customer');

        Livewire::test(EditProfile::class)
            ->fillForm([
                'name' => $customerUser->name,
                'password' => $invalidPassword,
                'passwordConfirmation' => $invalidPassword,
                'currentPassword' => 'OldPass123',
            ])
            ->call('save')
            ->assertHasFormErrors(['password'])
            ->assertNotNotified();

        $this->assertTrue(Hash::check('OldPass123', $customerUser->fresh()->password));
    }
}
