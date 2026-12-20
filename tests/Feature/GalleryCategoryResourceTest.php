<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\NavigationGroup;
use App\Enums\SeoRobots;
use App\Filament\Resources\GalleryCategories\GalleryCategoryResource;
use App\Filament\Resources\GalleryCategories\Pages\CreateGalleryCategory;
use App\Filament\Resources\GalleryCategories\Pages\EditGalleryCategory;
use App\Filament\Resources\GalleryCategories\Pages\ListGalleryCategories;
use App\Models\Gallery;
use App\Models\GalleryCategory;
use App\Models\User;
use App\Policies\GalleryCategoryPolicy;
use App\Services\GalleryCategoryService;
use App\Services\SeoService;
use Database\Seeders\GalleryCategorySeeder;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Filament\Support\Authorization\DenyResponse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class GalleryCategoryResourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');
        Storage::fake('public');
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

    public function test_gallery_category_policy_allows_backoffice_roles_and_blocks_deleting_category_with_galleries(): void
    {
        $policy = new GalleryCategoryPolicy;
        $emptyCategory = GalleryCategory::factory()->create();
        $usedCategory = GalleryCategory::factory()->create();
        Gallery::factory()->create(['category_id' => $usedCategory->id]);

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

    public function test_guest_is_redirected_to_admin_login_when_visiting_gallery_categories(): void
    {
        $adminDomain = (string) config('app.admin_domain');
        $category = GalleryCategory::factory()->create();

        $this->get("http://{$adminDomain}/gallery-categories")
            ->assertRedirect("http://{$adminDomain}/login");

        $this->get("http://{$adminDomain}/gallery-categories/create")
            ->assertRedirect("http://{$adminDomain}/login");

        $this->get("http://{$adminDomain}/gallery-categories/{$category->id}/edit")
            ->assertRedirect("http://{$adminDomain}/login");
    }

    public function test_user_without_role_receives_forbidden_for_gallery_categories(): void
    {
        $adminDomain = (string) config('app.admin_domain');
        $userWithoutRole = User::factory()->create();
        $category = GalleryCategory::factory()->create();

        $this->actingAs($userWithoutRole);

        $this->assertFalse(GalleryCategoryResource::canAccess());
        $this->get("http://{$adminDomain}/gallery-categories")->assertForbidden();
        $this->get("http://{$adminDomain}/gallery-categories/create")->assertForbidden();
        $this->get("http://{$adminDomain}/gallery-categories/{$category->id}/edit")->assertForbidden();

        Livewire::test(ListGalleryCategories::class)->assertForbidden();
        Livewire::test(CreateGalleryCategory::class)->assertForbidden();
        Livewire::test(EditGalleryCategory::class, ['record' => $category->id])->assertForbidden();
    }

    #[DataProvider('backofficeRoleProvider')]
    public function test_all_backoffice_roles_can_crud_gallery_categories_with_spatie_media_and_automatic_seo(string $roleState): void
    {
        $this->seed(GalleryCategorySeeder::class);

        $adminDomain = (string) config('app.admin_domain');
        $user = $this->createUserForRole($roleState);
        $this->actingAs($user);

        $this->assertSame(NavigationGroup::Galleries, GalleryCategoryResource::getNavigationGroup());
        $this->assertSame('Gallery Categories', GalleryCategoryResource::getNavigationLabel());
        $this->assertSame(1, GalleryCategoryResource::getNavigationSort());

        $this->get("http://{$adminDomain}/gallery-categories")
            ->assertOk()
            ->assertSee('Galleries', false)
            ->assertSee('Gallery Categories', false)
            ->assertSee('Gallery', false)
            ->assertSeeLivewire(ListGalleryCategories::class);

        $seededCategories = GalleryCategory::query()->orderBy('sequence')->get();

        Livewire::test(ListGalleryCategories::class)
            ->assertOk()
            ->assertCanSeeTableRecords($seededCategories)
            ->searchTable('Singapore')
            ->assertCanSeeTableRecords($seededCategories->where('slug', 'singapore'))
            ->assertCanNotSeeTableRecords($seededCategories->where('slug', '!=', 'singapore'));

        $coverUpload = UploadedFile::fake()->image('japan-cover.jpg', 1200, 630);

        Livewire::test(CreateGalleryCategory::class)
            ->assertOk()
            ->assertSchemaComponentDoesNotExist('seo.title')
            ->assertSchemaComponentDoesNotExist('seo.description')
            ->fillForm([
                'name' => 'Japan',
                'slug' => 'japan',
                'sequence' => 5,
                'description' => 'Dokumentasi musim sakura dan destinasi ikonik Jepang bersama Renas Tour.',
                'cover_image' => $coverUpload,
                'image_alt' => 'Gallery Wisata Jepang Musim Sakura',
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertNotified()
            ->assertRedirect(GalleryCategoryResource::getUrl('index'));

        $createdCategory = GalleryCategory::query()
            ->with(['media', 'seo'])
            ->where('slug', 'japan')
            ->firstOrFail();

        $coverMedia = $createdCategory->getCoverImageMedia();
        $this->assertNotNull($coverMedia);
        $coverMediaPath = ltrim($coverMedia->getPathRelativeToRoot(), '/');

        $this->assertSame('Japan', $createdCategory->name);
        $this->assertSame(5, $createdCategory->sequence);
        $this->assertSame($user->id, $createdCategory->create_by);
        $this->assertNull($createdCategory->update_by);
        $this->assertSame('Gallery Wisata Jepang Musim Sakura', $coverMedia->getCustomProperty('alt'));
        $this->assertSame('Gallery Japan', $createdCategory->seo->title);
        $this->assertSame('Dokumentasi musim sakura dan destinasi ikonik Jepang bersama Renas Tour.', $createdCategory->seo->description);
        $this->assertSame(SeoService::DEFAULT_AUTHOR, $createdCategory->seo->author);
        $this->assertSame(SeoRobots::IndexFollow->value, $createdCategory->seo->robots);
        $this->assertSame($coverMediaPath, $createdCategory->seo->image);
        $this->assertSame(route('visitor.gallery', ['cat' => 'japan']), $createdCategory->seo->getAttributes()['canonical_url']);
        Storage::disk('public')->assertExists($coverMediaPath);

        $replacementCover = UploadedFile::fake()->image('japan-autumn.jpg', 1200, 630);

        Livewire::test(EditGalleryCategory::class, ['record' => $createdCategory->id])
            ->assertOk()
            ->assertSchemaComponentDoesNotExist('seo.title')
            ->assertSchemaComponentDoesNotExist('seo.description')
            ->fillForm([
                'name' => 'Japan & Korea',
                'slug' => 'japan-korea',
                'description' => 'Dokumentasi perjalanan musim gugur Jepang dan Korea.',
                'cover_image' => [$replacementCover],
                'image_alt' => 'Gallery Musim Gugur Jepang Korea',
            ])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertNotified();

        $createdCategory->refresh()->load(['media', 'seo']);
        $replacementMedia = $createdCategory->getCoverImageMedia();
        $this->assertNotNull($replacementMedia);
        $replacementPath = ltrim($replacementMedia->getPathRelativeToRoot(), '/');

        $this->assertSame('Japan & Korea', $createdCategory->name);
        $this->assertSame('japan-korea', $createdCategory->slug);
        $this->assertSame($user->id, $createdCategory->update_by);
        $this->assertSame('Gallery Japan & Korea', $createdCategory->seo->title);
        $this->assertSame('Dokumentasi perjalanan musim gugur Jepang dan Korea.', $createdCategory->seo->description);
        $this->assertSame($replacementPath, $createdCategory->seo->image);
        $this->assertSame('Gallery Musim Gugur Jepang Korea', $replacementMedia->getCustomProperty('alt'));
        $this->assertSame(route('visitor.gallery', ['cat' => 'japan-korea']), $createdCategory->seo->getAttributes()['canonical_url']);
        $this->assertDatabaseMissing('media', ['id' => $coverMedia->id]);
        Storage::disk('public')->assertMissing($coverMediaPath);
        Storage::disk('public')->assertExists($replacementPath);

        $createdCategoryId = $createdCategory->id;

        Livewire::test(ListGalleryCategories::class)
            ->callAction(TestAction::make(DeleteAction::class)->table($createdCategory))
            ->assertNotified();

        $this->assertDatabaseMissing(GalleryCategory::class, ['id' => $createdCategoryId]);
        $this->assertDatabaseMissing('seo', ['model_type' => GalleryCategory::class, 'model_id' => $createdCategoryId]);
        $this->assertDatabaseMissing('media', ['id' => $replacementMedia->id]);
        Storage::disk('public')->assertMissing($replacementPath);
    }

    public function test_category_with_galleries_cannot_be_deleted_even_by_super_admin_and_preserves_media(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $usedCategory = GalleryCategory::factory()->create(['name' => 'Singapore', 'slug' => 'singapore']);
        $unusedCategory = GalleryCategory::factory()->create(['name' => 'Malaysia', 'slug' => 'malaysia']);
        Gallery::factory()->create(['category_id' => $usedCategory->id]);

        $usedCategoryMedia = $usedCategory
            ->addMedia(public_path('assets/images/singapore-hero.jpg'))
            ->preservingOriginal()
            ->toMediaCollection(GalleryCategory::COVER_IMAGE_MEDIA_COLLECTION, 'public');
        $usedMediaPath = ltrim($usedCategoryMedia->getPathRelativeToRoot(), '/');

        $this->actingAs($superAdmin);

        $this->assertFalse(GalleryCategoryResource::canDelete($usedCategory));
        $this->assertTrue(GalleryCategoryResource::canDelete($unusedCategory));
        $this->assertFalse(app(GalleryCategoryService::class)->delete($usedCategory));
        $this->assertFalse((bool) $usedCategory->delete());
        $this->assertDatabaseHas(GalleryCategory::class, ['id' => $usedCategory->id]);
        $this->assertDatabaseHas('media', ['id' => $usedCategoryMedia->id]);
        Storage::disk('public')->assertExists($usedMediaPath);

        Livewire::test(ListGalleryCategories::class)
            ->assertActionHidden(TestAction::make(DeleteAction::class)->table($usedCategory))
            ->assertActionVisible(TestAction::make(DeleteAction::class)->table($unusedCategory))
            ->selectTableRecords([$usedCategory->id, $unusedCategory->id])
            ->callAction(TestAction::make(DeleteBulkAction::class)->table()->bulk());

        $this->assertDatabaseHas(GalleryCategory::class, ['id' => $usedCategory->id]);
        $this->assertDatabaseMissing(GalleryCategory::class, ['id' => $unusedCategory->id]);

        Livewire::test(EditGalleryCategory::class, ['record' => $usedCategory->id])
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
                ['name' => 'Singapore', 'slug' => 'singapore-baru'],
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
    public function test_create_gallery_category_validates_input(array $formData, array $expectedErrors): void
    {
        $employee = User::factory()->employee()->create();
        GalleryCategory::factory()->create(['name' => 'Singapore', 'slug' => 'singapore']);

        $this->actingAs($employee);

        Livewire::test(CreateGalleryCategory::class)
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
