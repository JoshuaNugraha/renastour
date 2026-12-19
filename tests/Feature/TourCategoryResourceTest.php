<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\NavigationGroup;
use App\Filament\Resources\TourCategories\Pages\CreateTourCategory;
use App\Filament\Resources\TourCategories\Pages\EditTourCategory;
use App\Filament\Resources\TourCategories\Pages\ListTourCategories;
use App\Filament\Resources\TourCategories\TourCategoryResource;
use App\Models\Tour;
use App\Models\TourCategory;
use App\Models\User;
use App\Policies\TourCategoryPolicy;
use App\Services\TourCategoryService;
use Database\Seeders\TourCategorySeeder;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Filament\Support\Authorization\DenyResponse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class TourCategoryResourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function backofficeRoleProvider(): array
    {
        return [
            'super admin role' => ['super_admin'],
            'admin role' => ['admin'],
            'employee role' => ['employee'],
        ];
    }

    public function test_tour_category_policy_allows_all_backoffice_roles_and_blocks_deleting_category_with_tours(): void
    {
        $policy = new TourCategoryPolicy;
        $emptyCategory = TourCategory::factory()->create();
        $usedCategory = TourCategory::factory()->create();
        Tour::factory()->create(['category_id' => $usedCategory->id]);

        $superAdmin = User::factory()->superAdmin()->create();
        $admin = User::factory()->admin()->create();
        $employee = User::factory()->employee()->create();
        $unassignedUser = User::factory()->create();

        foreach ([$superAdmin, $admin, $employee] as $backofficeUser) {
            $this->assertTrue($policy->viewAny($backofficeUser));
            $this->assertTrue($policy->view($backofficeUser, $emptyCategory));
            $this->assertTrue($policy->create($backofficeUser));
            $this->assertTrue($policy->update($backofficeUser, $emptyCategory));
            $this->assertTrue($policy->deleteAny($backofficeUser));
            $this->assertTrue($policy->delete($backofficeUser, $emptyCategory));
            $this->assertFalse($policy->restore($backofficeUser, $emptyCategory));
            $this->assertFalse($policy->forceDelete($backofficeUser, $emptyCategory));

            $deleteUsedResponse = $policy->delete($backofficeUser, $usedCategory);
            $this->assertInstanceOf(DenyResponse::class, $deleteUsedResponse);
            $this->assertTrue($deleteUsedResponse->denied());
        }

        $this->assertFalse($policy->viewAny($unassignedUser));
        $this->assertFalse($policy->view($unassignedUser, $emptyCategory));
        $this->assertFalse($policy->create($unassignedUser));
        $this->assertFalse($policy->update($unassignedUser, $emptyCategory));
        $this->assertFalse($policy->delete($unassignedUser, $emptyCategory));
        $this->assertFalse($policy->deleteAny($unassignedUser));
    }

    public function test_guest_is_redirected_to_admin_login_when_visiting_tour_categories(): void
    {
        $adminDomain = (string) config('app.admin_domain');
        $category = TourCategory::factory()->create();

        $this->get("http://{$adminDomain}/tour-categories")
            ->assertRedirect("http://{$adminDomain}/login");

        $this->get("http://{$adminDomain}/tour-categories/create")
            ->assertRedirect("http://{$adminDomain}/login");

        $this->get("http://{$adminDomain}/tour-categories/{$category->id}/edit")
            ->assertRedirect("http://{$adminDomain}/login");
    }

    public function test_user_without_role_receives_forbidden_for_tour_categories(): void
    {
        $adminDomain = (string) config('app.admin_domain');
        $userWithoutRole = User::factory()->create();
        $category = TourCategory::factory()->create();

        $this->actingAs($userWithoutRole);

        $this->assertFalse(TourCategoryResource::canAccess());
        $this->get("http://{$adminDomain}/tour-categories")->assertForbidden();
        $this->get("http://{$adminDomain}/tour-categories/create")->assertForbidden();
        $this->get("http://{$adminDomain}/tour-categories/{$category->id}/edit")->assertForbidden();

        Livewire::test(ListTourCategories::class)->assertForbidden();
        Livewire::test(CreateTourCategory::class)->assertForbidden();
        Livewire::test(EditTourCategory::class, ['record' => $category->id])->assertForbidden();
    }

    #[DataProvider('backofficeRoleProvider')]
    public function test_all_backoffice_roles_can_view_and_crud_tour_categories_from_database(string $roleState): void
    {
        $this->seed(TourCategorySeeder::class);

        $adminDomain = (string) config('app.admin_domain');
        $user = $this->createUserForRole($roleState);
        $this->actingAs($user);

        $this->assertSame(NavigationGroup::Tours, TourCategoryResource::getNavigationGroup());
        $this->assertSame('Tour Categories', TourCategoryResource::getNavigationLabel());
        $this->assertSame(1, TourCategoryResource::getNavigationSort());

        $this->get("http://{$adminDomain}/tour-categories")
            ->assertOk()
            ->assertSee('Tours', false)
            ->assertSee('Tour Categories', false)
            ->assertSee('Tour List', false)
            ->assertSeeLivewire(ListTourCategories::class);

        $seededCategories = TourCategory::query()->orderBy('name')->get();

        Livewire::test(ListTourCategories::class)
            ->assertOk()
            ->assertCanSeeTableRecords($seededCategories)
            ->searchTable('Singapore')
            ->assertCanSeeTableRecords($seededCategories->where('slug', 'singapore'))
            ->assertCanNotSeeTableRecords($seededCategories->where('slug', '!=', 'singapore'));

        Livewire::test(CreateTourCategory::class)
            ->fillForm([
                'name' => 'Japan',
                'slug' => 'japan',
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertNotified()
            ->assertRedirect(TourCategoryResource::getUrl('index'));

        $createdCategory = TourCategory::query()->where('slug', 'japan')->firstOrFail();
        $this->assertSame('Japan', $createdCategory->name);
        $this->assertSame($user->id, $createdCategory->create_by);
        $this->assertNull($createdCategory->update_by);

        Livewire::test(EditTourCategory::class, ['record' => $createdCategory->id])
            ->fillForm([
                'name' => 'Japan & Korea',
                'slug' => 'japan-korea',
            ])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertNotified();

        $createdCategory->refresh();
        $this->assertSame('Japan & Korea', $createdCategory->name);
        $this->assertSame('japan-korea', $createdCategory->slug);
        $this->assertSame($user->id, $createdCategory->update_by);

        Livewire::test(ListTourCategories::class)
            ->callAction(TestAction::make(DeleteAction::class)->table($createdCategory))
            ->assertNotified();

        $this->assertDatabaseMissing(TourCategory::class, ['id' => $createdCategory->id]);
    }

    public function test_category_with_tours_cannot_be_deleted_even_by_super_admin_and_bulk_delete_skips_it(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $usedCategory = TourCategory::factory()->create(['name' => 'Singapore', 'slug' => 'singapore']);
        $unusedCategory = TourCategory::factory()->create(['name' => 'Malaysia', 'slug' => 'malaysia']);
        Tour::factory()->create(['category_id' => $usedCategory->id]);

        $this->actingAs($superAdmin);

        $this->assertFalse(TourCategoryResource::canDelete($usedCategory));
        $this->assertTrue(TourCategoryResource::canDelete($unusedCategory));
        $this->assertFalse(app(TourCategoryService::class)->delete($usedCategory));
        $this->assertFalse((bool) $usedCategory->delete());
        $this->assertDatabaseHas(TourCategory::class, ['id' => $usedCategory->id]);

        Livewire::test(ListTourCategories::class)
            ->assertActionHidden(TestAction::make(DeleteAction::class)->table($usedCategory))
            ->assertActionVisible(TestAction::make(DeleteAction::class)->table($unusedCategory))
            ->selectTableRecords([$usedCategory->id, $unusedCategory->id])
            ->callAction(TestAction::make(DeleteBulkAction::class)->table()->bulk());

        $this->assertDatabaseHas(TourCategory::class, ['id' => $usedCategory->id]);
        $this->assertDatabaseMissing(TourCategory::class, ['id' => $unusedCategory->id]);

        Livewire::test(EditTourCategory::class, ['record' => $usedCategory->id])
            ->assertActionHidden(DeleteAction::class);
    }

    /**
     * @return array<string, array{0: array<string, mixed>, 1: array<string, string>}>
     */
    public static function invalidCategoryDataProvider(): array
    {
        return [
            'empty name and slug' => [
                ['name' => '', 'slug' => ''],
                ['name' => 'required', 'slug' => 'required'],
            ],
            'duplicate name' => [
                ['name' => 'Singapore', 'slug' => 'singapore-new'],
                ['name' => 'unique'],
            ],
            'duplicate slug' => [
                ['name' => 'Singapore Baru', 'slug' => 'singapore'],
                ['slug' => 'unique'],
            ],
            'invalid slug characters' => [
                ['name' => 'South Korea', 'slug' => 'south korea!'],
                ['slug' => 'alpha_dash'],
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $formData
     * @param  array<string, string>  $expectedErrors
     */
    #[DataProvider('invalidCategoryDataProvider')]
    public function test_create_tour_category_validates_input(array $formData, array $expectedErrors): void
    {
        $employee = User::factory()->employee()->create();
        TourCategory::factory()->create(['name' => 'Singapore', 'slug' => 'singapore']);

        $this->actingAs($employee);

        Livewire::test(CreateTourCategory::class)
            ->fillForm($formData)
            ->call('create')
            ->assertHasFormErrors($expectedErrors)
            ->assertNotNotified();
    }

    private function createUserForRole(string $roleState): User
    {
        return match ($roleState) {
            'super_admin' => User::factory()->superAdmin()->create(),
            'admin' => User::factory()->admin()->create(),
            default => User::factory()->employee()->create(),
        };
    }
}
