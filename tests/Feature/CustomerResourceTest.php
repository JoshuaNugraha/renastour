<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Filament\Resources\Customers\CustomerResource;
use App\Filament\Resources\Customers\Pages\CreateCustomer;
use App\Filament\Resources\Customers\Pages\EditCustomer;
use App\Filament\Resources\Customers\Pages\ListCustomers;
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

class CustomerResourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');
    }

    public function test_guest_is_redirected_to_admin_login_when_visiting_customers(): void
    {
        $adminDomain = (string) config('app.admin_domain');
        $customerUser = User::factory()->customer()->create();

        $this->get("http://{$adminDomain}/customers")
            ->assertRedirect("http://{$adminDomain}/login");

        $this->get("http://{$adminDomain}/customers/create")
            ->assertRedirect("http://{$adminDomain}/login");

        $this->get("http://{$adminDomain}/customers/{$customerUser->id}/edit")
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
    public function test_non_super_admin_users_receive_forbidden_for_customers_pages(string $roleState): void
    {
        $adminDomain = (string) config('app.admin_domain');
        $customerUser = User::factory()->customer()->create();

        $actor = match ($roleState) {
            'admin' => User::factory()->admin()->create(),
            'employee' => User::factory()->employee()->create(),
            'customer' => User::factory()->customer()->create(),
            default => User::factory()->create(),
        };

        $this->actingAs($actor);

        $this->assertFalse(CustomerResource::canAccess());
        $this->get("http://{$adminDomain}/customers")->assertForbidden();
        $this->get("http://{$adminDomain}/customers/create")->assertForbidden();
        $this->get("http://{$adminDomain}/customers/{$customerUser->id}/edit")->assertForbidden();

        Livewire::test(ListCustomers::class)->assertForbidden();
        Livewire::test(CreateCustomer::class)->assertForbidden();
        Livewire::test(EditCustomer::class, ['record' => $customerUser->id])->assertForbidden();
    }

    public function test_customers_menu_is_top_level_and_only_lists_customer_role_users(): void
    {
        $adminDomain = (string) config('app.admin_domain');
        $superAdmin = User::factory()->superAdmin()->create();
        $adminUser = User::factory()->admin()->create();
        $employeeUser = User::factory()->employee()->create();
        $customerUser = User::factory()->customer()->create();

        $this->actingAs($superAdmin);

        $this->assertNull(CustomerResource::getNavigationGroup());

        $this->get("http://{$adminDomain}/customers")
            ->assertOk()
            ->assertSeeLivewire(ListCustomers::class);

        Livewire::test(ListCustomers::class)
            ->assertCanSeeTableRecords([$customerUser])
            ->assertCanNotSeeTableRecords([$superAdmin, $adminUser, $employeeUser]);

        $this->get("http://{$adminDomain}/customers/{$adminUser->id}/edit")
            ->assertNotFound();
    }

    public function test_super_admin_can_create_update_and_delete_customers(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();

        $this->actingAs($superAdmin);

        Livewire::test(CreateCustomer::class)
            ->fillForm([
                'name' => 'Siti Pelanggan',
                'email' => 'siti@example.com',
                'password' => 'SecretPass123!',
                'is_email_verified' => false,
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertNotified()
            ->assertRedirect(CustomerResource::getUrl('index'));

        $createdCustomer = User::query()->where('email', 'siti@example.com')->first();

        $this->assertNotNull($createdCustomer);
        $this->assertTrue($createdCustomer->isCustomer());
        $this->assertFalse($createdCustomer->hasBackofficeRole());
        $this->assertFalse($createdCustomer->hasVerifiedEmail());
        $this->assertTrue(Hash::check('SecretPass123!', $createdCustomer->password));

        Livewire::test(EditCustomer::class, ['record' => $createdCustomer->id])
            ->assertSchemaStateSet([
                'name' => 'Siti Pelanggan',
                'email' => 'siti@example.com',
                'is_email_verified' => false,
            ])
            ->fillForm([
                'name' => 'Siti Verified',
                'email' => 'siti@example.com',
                'password' => null,
                'is_email_verified' => true,
            ])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertNotified();

        $createdCustomer->refresh();

        $this->assertSame('Siti Verified', $createdCustomer->name);
        $this->assertTrue($createdCustomer->isCustomer());
        $this->assertTrue($createdCustomer->hasVerifiedEmail());
        $this->assertTrue(Hash::check('SecretPass123!', $createdCustomer->password));

        Livewire::test(EditCustomer::class, ['record' => $createdCustomer->id])
            ->callAction(DeleteAction::class)
            ->assertNotified();

        $this->assertDatabaseMissing('users', ['id' => $createdCustomer->id]);
    }

    public function test_super_admin_can_manually_verify_unverified_customer_from_table_and_edit_page(): void
    {
        Event::fake([Verified::class]);

        $portalDomain = (string) config('app.portal_domain');
        $superAdmin = User::factory()->superAdmin()->create();
        $firstUnverifiedCustomer = User::factory()->customer()->unverified()->create();
        $secondUnverifiedCustomer = User::factory()->customer()->unverified()->create();
        $verifiedCustomer = User::factory()->customer()->create();

        $this->actingAs($superAdmin);

        Livewire::test(ListCustomers::class)
            ->assertCanSeeTableRecords([$firstUnverifiedCustomer, $secondUnverifiedCustomer, $verifiedCustomer])
            ->assertActionVisible(TestAction::make('verifyEmail')->table($firstUnverifiedCustomer))
            ->assertActionHidden(TestAction::make('verifyEmail')->table($verifiedCustomer))
            ->callAction(TestAction::make('verifyEmail')->table($firstUnverifiedCustomer))
            ->assertNotified('Email customer berhasil diverifikasi');

        $this->assertTrue($firstUnverifiedCustomer->fresh()->hasVerifiedEmail());

        Livewire::test(EditCustomer::class, ['record' => $verifiedCustomer->id])
            ->assertActionHidden('verifyEmail');

        Livewire::test(EditCustomer::class, ['record' => $secondUnverifiedCustomer->id])
            ->assertActionVisible('verifyEmail')
            ->callAction('verifyEmail')
            ->assertNotified('Email customer berhasil diverifikasi')
            ->assertActionHidden('verifyEmail');

        $this->assertTrue($secondUnverifiedCustomer->fresh()->hasVerifiedEmail());

        Event::assertDispatchedTimes(Verified::class, 2);

        $this->actingAs($firstUnverifiedCustomer->fresh())
            ->get("http://{$portalDomain}/")
            ->assertOk();
    }

    public function test_super_admin_can_filter_customers_by_verification_status(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $unverifiedCustomer = User::factory()->customer()->unverified()->create();
        $verifiedCustomer = User::factory()->customer()->create();

        $this->actingAs($superAdmin);

        Livewire::test(ListCustomers::class)
            ->filterTable('verification_status', 'unverified')
            ->assertCanSeeTableRecords([$unverifiedCustomer])
            ->assertCanNotSeeTableRecords([$verifiedCustomer])
            ->resetTableFilters()
            ->filterTable('verification_status', 'verified')
            ->assertCanSeeTableRecords([$verifiedCustomer])
            ->assertCanNotSeeTableRecords([$unverifiedCustomer]);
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
    public function test_customer_form_enforces_password_rules(string $invalidPassword): void
    {
        $superAdmin = User::factory()->superAdmin()->create();

        $this->actingAs($superAdmin);

        Livewire::test(CreateCustomer::class)
            ->fillForm([
                'name' => 'Weak Password Customer',
                'email' => 'weak-customer@example.com',
                'password' => $invalidPassword,
                'is_email_verified' => true,
            ])
            ->call('create')
            ->assertHasFormErrors(['password']);
    }

    public function test_customer_form_auto_generate_password_creates_valid_combination(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();

        $this->actingAs($superAdmin);

        $component = Livewire::test(CreateCustomer::class)
            ->fillForm([
                'name' => 'Generated Customer',
                'email' => 'generated-customer@example.com',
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

        $createdCustomer = User::query()->where('email', 'generated-customer@example.com')->first();

        $this->assertNotNull($createdCustomer);
        $this->assertTrue($createdCustomer->isCustomer());
        $this->assertTrue(Hash::check($generatedPassword, $createdCustomer->password));
    }
}
