<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\NavigationGroup;
use App\Enums\UserRole;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class UserResourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');
    }

    public function test_guest_is_redirected_to_admin_login_when_visiting_users(): void
    {
        $adminDomain = (string) config('app.admin_domain');
        $targetUser = User::factory()->employee()->create();

        $this->get("http://{$adminDomain}/users")
            ->assertRedirect("http://{$adminDomain}/login");

        $this->get("http://{$adminDomain}/users/create")
            ->assertRedirect("http://{$adminDomain}/login");

        $this->get("http://{$adminDomain}/users/{$targetUser->id}/edit")
            ->assertRedirect("http://{$adminDomain}/login");
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function nonSuperAdminRoleProvider(): array
    {
        return [
            'admin role' => ['admin'],
            'employee role' => ['employee'],
            'customer role' => ['customer'],
            'user without role' => ['none'],
        ];
    }

    #[DataProvider('nonSuperAdminRoleProvider')]
    public function test_non_super_admin_users_receive_forbidden_for_users_pages(string $roleState): void
    {
        $adminDomain = (string) config('app.admin_domain');
        $targetUser = User::factory()->employee()->create();

        $actor = match ($roleState) {
            'admin' => User::factory()->admin()->create(),
            'employee' => User::factory()->employee()->create(),
            'customer' => User::factory()->customer()->create(),
            default => User::factory()->create(),
        };

        $this->actingAs($actor);

        $this->assertFalse(UserResource::canAccess());
        $this->get("http://{$adminDomain}/users")->assertForbidden();
        $this->get("http://{$adminDomain}/users/create")->assertForbidden();
        $this->get("http://{$adminDomain}/users/{$targetUser->id}/edit")->assertForbidden();

        Livewire::test(ListUsers::class)->assertForbidden();
        Livewire::test(CreateUser::class)->assertForbidden();
        Livewire::test(EditUser::class, ['record' => $targetUser->id])->assertForbidden();
    }

    public function test_users_menu_excludes_customer_role_users(): void
    {
        $adminDomain = (string) config('app.admin_domain');
        $superAdmin = User::factory()->superAdmin()->create();
        $adminUser = User::factory()->admin()->create();
        $employeeUser = User::factory()->employee()->create();
        $customerUser = User::factory()->customer()->create();

        $this->actingAs($superAdmin);

        $this->assertSame(NavigationGroup::Settings, UserResource::getNavigationGroup());

        Livewire::test(ListUsers::class)
            ->assertCanSeeTableRecords([$superAdmin, $adminUser, $employeeUser])
            ->assertCanNotSeeTableRecords([$customerUser]);

        $this->get("http://{$adminDomain}/users/{$customerUser->id}/edit")
            ->assertNotFound();

        Livewire::test(CreateUser::class)
            ->fillForm([
                'name' => 'Invalid Role Choice',
                'email' => 'invalid-role@example.com',
                'role' => UserRole::Customer->value,
                'password' => 'SecretPass123!',
                'is_email_verified' => true,
            ])
            ->call('create')
            ->assertHasFormErrors(['role']);
    }

    public function test_super_admin_can_view_create_update_and_delete_backoffice_users(): void
    {
        $adminDomain = (string) config('app.admin_domain');
        $superAdmin = User::factory()->superAdmin()->create();

        $this->actingAs($superAdmin);

        $this->assertTrue(UserResource::canAccess());
        $this->get("http://{$adminDomain}/users")
            ->assertOk()
            ->assertSeeLivewire(ListUsers::class);

        Livewire::test(CreateUser::class)
            ->fillForm([
                'name' => 'Rina Staff',
                'email' => 'rina@example.com',
                'role' => UserRole::Employee->value,
                'password' => 'SecretPass123!',
                'is_email_verified' => false,
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertNotified()
            ->assertRedirect(UserResource::getUrl('index'));

        $createdUser = User::query()->where('email', 'rina@example.com')->first();

        $this->assertNotNull($createdUser);
        $this->assertTrue($createdUser->isEmployee());
        $this->assertFalse($createdUser->hasVerifiedEmail());
        $this->assertTrue(Hash::check('SecretPass123!', $createdUser->password));

        Livewire::test(EditUser::class, ['record' => $createdUser->id])
            ->assertSchemaStateSet([
                'name' => 'Rina Staff',
                'email' => 'rina@example.com',
                'role' => UserRole::Employee->value,
                'is_email_verified' => false,
            ])
            ->fillForm([
                'name' => 'Rina Admin',
                'email' => 'rina@example.com',
                'role' => UserRole::Admin->value,
                'password' => null,
                'is_email_verified' => true,
            ])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertNotified();

        $createdUser->refresh();

        $this->assertSame('Rina Admin', $createdUser->name);
        $this->assertTrue($createdUser->isAdmin());
        $this->assertFalse($createdUser->isEmployee());
        $this->assertTrue($createdUser->hasVerifiedEmail());
        $this->assertTrue(Hash::check('SecretPass123!', $createdUser->password));

        Livewire::test(EditUser::class, ['record' => $createdUser->id])
            ->callAction(DeleteAction::class)
            ->assertNotified();

        $this->assertDatabaseMissing('users', ['id' => $createdUser->id]);
    }

    public function test_super_admin_cannot_delete_their_own_account(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();

        $this->actingAs($superAdmin);

        $this->assertFalse(UserResource::canDelete($superAdmin));

        Livewire::test(EditUser::class, ['record' => $superAdmin->id])
            ->assertActionHidden(DeleteAction::class);

        $this->assertDatabaseHas('users', ['id' => $superAdmin->id]);
    }

    public function test_super_admin_can_manually_verify_unverified_backoffice_user_from_table_and_edit_page(): void
    {
        Event::fake([Verified::class]);

        $superAdmin = User::factory()->superAdmin()->create();
        $unverifiedEmployee = User::factory()->employee()->unverified()->create();
        $unverifiedAdmin = User::factory()->admin()->unverified()->create();
        $verifiedAdmin = User::factory()->admin()->create();

        $this->actingAs($superAdmin);

        Livewire::test(ListUsers::class)
            ->assertCanSeeTableRecords([$unverifiedEmployee, $unverifiedAdmin, $verifiedAdmin])
            ->assertActionVisible(TestAction::make('verifyEmail')->table($unverifiedEmployee))
            ->assertActionHidden(TestAction::make('verifyEmail')->table($verifiedAdmin))
            ->callAction(TestAction::make('verifyEmail')->table($unverifiedEmployee))
            ->assertNotified('Email user berhasil diverifikasi');

        $this->assertTrue($unverifiedEmployee->fresh()->hasVerifiedEmail());

        Livewire::test(EditUser::class, ['record' => $verifiedAdmin->id])
            ->assertActionHidden('verifyEmail');

        Livewire::test(EditUser::class, ['record' => $unverifiedAdmin->id])
            ->assertActionVisible('verifyEmail')
            ->callAction('verifyEmail')
            ->assertNotified('Email user berhasil diverifikasi')
            ->assertActionHidden('verifyEmail');

        $this->assertTrue($unverifiedAdmin->fresh()->hasVerifiedEmail());

        Event::assertDispatchedTimes(Verified::class, 2);
    }

    public function test_super_admin_can_filter_users_by_verification_status_and_role(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $unverifiedEmployee = User::factory()->employee()->unverified()->create();
        $verifiedAdmin = User::factory()->admin()->create();
        $unverifiedCustomer = User::factory()->customer()->unverified()->create();

        $this->actingAs($superAdmin);

        Livewire::test(ListUsers::class)
            ->filterTable('verification_status', 'unverified')
            ->assertCanSeeTableRecords([$unverifiedEmployee])
            ->assertCanNotSeeTableRecords([$verifiedAdmin, $superAdmin, $unverifiedCustomer])
            ->resetTableFilters()
            ->filterTable('role', UserRole::Admin->value)
            ->assertCanSeeTableRecords([$verifiedAdmin])
            ->assertCanNotSeeTableRecords([$unverifiedEmployee, $superAdmin, $unverifiedCustomer]);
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
    public function test_user_form_enforces_password_rules(string $invalidPassword): void
    {
        $superAdmin = User::factory()->superAdmin()->create();

        $this->actingAs($superAdmin);

        Livewire::test(CreateUser::class)
            ->fillForm([
                'name' => 'Weak Password Staff',
                'email' => 'weak-staff@example.com',
                'role' => UserRole::Employee->value,
                'password' => $invalidPassword,
                'is_email_verified' => true,
            ])
            ->call('create')
            ->assertHasFormErrors(['password']);
    }

    public function test_user_form_auto_generate_password_creates_valid_combination(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();

        $this->actingAs($superAdmin);

        $component = Livewire::test(CreateUser::class)
            ->fillForm([
                'name' => 'Generated Staff',
                'email' => 'generated-staff@example.com',
                'role' => UserRole::Employee->value,
                'is_email_verified' => true,
            ])
            ->callAction(TestAction::make('generatePassword')->schemaComponent('password'));

        $generatedPassword = (string) $component->get('data.password');

        $this->assertGreaterThanOrEqual(8, strlen($generatedPassword));
        $this->assertLessThanOrEqual(16, strlen($generatedPassword));
        $this->assertMatchesRegularExpression('/[A-Z]/', $generatedPassword);
        $this->assertMatchesRegularExpression('/[a-z]/', $generatedPassword);
        $this->assertMatchesRegularExpression('/[0-9]/', $generatedPassword);

        $component
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertNotified();

        $createdUser = User::query()->where('email', 'generated-staff@example.com')->first();

        $this->assertNotNull($createdUser);
        $this->assertTrue(Hash::check($generatedPassword, $createdUser->password));
    }
}
