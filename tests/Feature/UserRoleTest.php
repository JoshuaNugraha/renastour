<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class UserRoleTest extends TestCase
{
    use RefreshDatabase;

    public function test_role_seeder_creates_all_three_roles_idempotently(): void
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
        $this->assertCount(3, $roleNames);
    }

    public function test_database_seeder_creates_super_admin_idempotently_from_config(): void
    {
        config()->set('app.super_admin', [
            'name' => 'Owner Renastour',
            'email' => 'owner@renastour.com',
            'password' => 'SecretPass123!',
        ]);

        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(1, User::query()->where('email', 'owner@renastour.com')->count());

        $superAdmin = User::query()->where('email', 'owner@renastour.com')->firstOrFail();

        $this->assertSame('Owner Renastour', $superAdmin->name);
        $this->assertNotNull($superAdmin->email_verified_at);
        $this->assertTrue(Hash::check('SecretPass123!', $superAdmin->password));
        $this->assertTrue($superAdmin->isSuperAdmin());
    }

    public function test_user_factory_role_states_assign_expected_roles(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $admin = User::factory()->admin()->create();
        $employee = User::factory()->employee()->create();

        $this->assertTrue($superAdmin->isSuperAdmin());
        $this->assertFalse($superAdmin->isAdmin());
        $this->assertFalse($superAdmin->isEmployee());

        $this->assertTrue($admin->isAdmin());
        $this->assertFalse($admin->isSuperAdmin());
        $this->assertFalse($admin->isEmployee());

        $this->assertTrue($employee->isEmployee());
        $this->assertFalse($employee->isSuperAdmin());
        $this->assertFalse($employee->isAdmin());
    }

    public function test_super_admin_bypasses_gate_checks_while_other_roles_do_not(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $admin = User::factory()->admin()->create();
        $employee = User::factory()->employee()->create();

        $this->assertTrue(Gate::forUser($superAdmin)->allows('manage-system-settings'));
        $this->assertFalse(Gate::forUser($admin)->allows('manage-system-settings'));
        $this->assertFalse(Gate::forUser($employee)->allows('manage-system-settings'));
    }
}
