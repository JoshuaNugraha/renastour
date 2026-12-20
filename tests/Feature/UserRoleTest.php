<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\CustomerSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class UserRoleTest extends TestCase
{
    use RefreshDatabase;

    public function test_role_seeder_creates_all_four_roles_idempotently(): void
    {
        $this->seed(RoleSeeder::class);
        $this->seed(RoleSeeder::class);

        $roleNames = Role::query()
            ->where('guard_name', 'web')
            ->pluck('name')
            ->sort()
            ->values()
            ->all();

        $expectedRoleNames = UserRole::values();
        sort($expectedRoleNames);

        $this->assertSame($expectedRoleNames, $roleNames);
        $this->assertCount(4, $roleNames);
    }

    public function test_customer_seeder_creates_default_customer_idempotently(): void
    {
        $this->seed(CustomerSeeder::class);
        $this->seed(CustomerSeeder::class);

        $customerUsers = User::query()
            ->where('email', 'customer@renastour.com')
            ->get();

        $this->assertCount(1, $customerUsers);

        $customerUser = $customerUsers->first();

        $this->assertNotNull($customerUser);
        $this->assertTrue($customerUser->isCustomer());
        $this->assertFalse($customerUser->hasBackofficeRole());
    }

    public function test_user_factory_role_states_assign_expected_roles(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $admin = User::factory()->admin()->create();
        $employee = User::factory()->employee()->create();
        $customer = User::factory()->customer()->create();

        $this->assertTrue($superAdmin->isSuperAdmin());
        $this->assertFalse($superAdmin->isAdmin());
        $this->assertFalse($superAdmin->isEmployee());
        $this->assertFalse($superAdmin->isCustomer());
        $this->assertTrue($superAdmin->hasBackofficeRole());

        $this->assertTrue($admin->isAdmin());
        $this->assertFalse($admin->isSuperAdmin());
        $this->assertFalse($admin->isEmployee());
        $this->assertFalse($admin->isCustomer());
        $this->assertTrue($admin->hasBackofficeRole());

        $this->assertTrue($employee->isEmployee());
        $this->assertFalse($employee->isSuperAdmin());
        $this->assertFalse($employee->isAdmin());
        $this->assertFalse($employee->isCustomer());
        $this->assertTrue($employee->hasBackofficeRole());

        $this->assertTrue($customer->isCustomer());
        $this->assertFalse($customer->isSuperAdmin());
        $this->assertFalse($customer->isAdmin());
        $this->assertFalse($customer->isEmployee());
        $this->assertFalse($customer->hasBackofficeRole());
    }

    public function test_super_admin_bypasses_gate_checks_while_other_roles_do_not(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $admin = User::factory()->admin()->create();
        $employee = User::factory()->employee()->create();
        $customer = User::factory()->customer()->create();

        $this->assertTrue(Gate::forUser($superAdmin)->allows('manage-system-settings'));
        $this->assertFalse(Gate::forUser($admin)->allows('manage-system-settings'));
        $this->assertFalse(Gate::forUser($employee)->allows('manage-system-settings'));
        $this->assertFalse(Gate::forUser($customer)->allows('manage-system-settings'));
    }
}
