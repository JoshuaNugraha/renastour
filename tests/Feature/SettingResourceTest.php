<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\NavigationGroup;
use App\Enums\PageKey;
use App\Filament\Resources\Settings\Pages\EditSetting;
use App\Filament\Resources\Settings\Pages\ListSettings;
use App\Filament\Resources\Settings\SettingResource;
use App\Models\Page;
use App\Models\Setting;
use App\Models\User;
use App\Policies\PagePolicy;
use App\Policies\SettingPolicy;
use App\Services\SettingService;
use Database\Seeders\SettingSeeder;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SettingResourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');
    }

    public function test_setting_seeder_creates_single_default_record_idempotently_without_overwriting_edits(): void
    {
        $this->seed(SettingSeeder::class);

        $setting = Setting::query()->firstOrFail();
        $this->assertSame(1, Setting::query()->count());
        $this->assertSame(SettingService::DEFAULT_ATTRIBUTES['email'], $setting->email);
        $this->assertNull($setting->create_by);
        $this->assertNull($setting->update_by);

        $setting->update(['email' => 'custom@renastour.id']);

        $this->seed(SettingSeeder::class);

        $this->assertSame(1, Setting::query()->count());
        $this->assertSame('custom@renastour.id', $setting->refresh()->email);
    }

    public function test_setting_model_tracks_create_by_and_update_by_for_authenticated_users(): void
    {
        $creator = User::factory()->superAdmin()->create();
        $updater = User::factory()->superAdmin()->create();

        $this->actingAs($creator);
        $setting = Setting::query()->create(SettingService::DEFAULT_ATTRIBUTES);

        $this->assertSame($creator->id, $setting->create_by);
        $this->assertNull($setting->update_by);

        $this->actingAs($updater);
        $setting->update(['email' => 'updated@renastour.id']);

        $setting->refresh();
        $this->assertSame($creator->id, $setting->create_by);
        $this->assertSame($updater->id, $setting->update_by);
        $this->assertTrue($setting->creator->is($creator));
        $this->assertTrue($setting->updater->is($updater));
    }

    public function test_setting_policy_only_allows_super_admin_to_view_and_update_and_never_create_or_delete(): void
    {
        $policy = new SettingPolicy;
        $setting = Setting::factory()->make();

        $superAdmin = User::factory()->superAdmin()->create();
        $admin = User::factory()->admin()->create();
        $employee = User::factory()->employee()->create();

        $this->assertTrue($policy->viewAny($superAdmin));
        $this->assertTrue($policy->view($superAdmin, $setting));
        $this->assertTrue($policy->update($superAdmin, $setting));
        $this->assertFalse($policy->create($superAdmin));
        $this->assertFalse($policy->delete($superAdmin, $setting));
        $this->assertFalse($policy->deleteAny($superAdmin));
        $this->assertFalse($policy->restore($superAdmin, $setting));
        $this->assertFalse($policy->forceDelete($superAdmin, $setting));

        foreach ([$admin, $employee] as $nonSuperAdmin) {
            $this->assertFalse($policy->viewAny($nonSuperAdmin));
            $this->assertFalse($policy->view($nonSuperAdmin, $setting));
            $this->assertFalse($policy->update($nonSuperAdmin, $setting));
            $this->assertFalse($policy->create($nonSuperAdmin));
            $this->assertFalse($policy->delete($nonSuperAdmin, $setting));
            $this->assertFalse($policy->deleteAny($nonSuperAdmin));
            $this->assertFalse($policy->restore($nonSuperAdmin, $setting));
            $this->assertFalse($policy->forceDelete($nonSuperAdmin, $setting));
        }
    }

    public function test_page_policy_only_allows_super_admin_to_view_and_update_and_never_create_or_delete(): void
    {
        $policy = new PagePolicy;
        $page = Page::factory()->make();

        $superAdmin = User::factory()->superAdmin()->create();
        $admin = User::factory()->admin()->create();
        $employee = User::factory()->employee()->create();

        $this->assertTrue($policy->viewAny($superAdmin));
        $this->assertTrue($policy->view($superAdmin, $page));
        $this->assertTrue($policy->update($superAdmin, $page));
        $this->assertFalse($policy->create($superAdmin));
        $this->assertFalse($policy->delete($superAdmin, $page));
        $this->assertFalse($policy->deleteAny($superAdmin));
        $this->assertFalse($policy->restore($superAdmin, $page));
        $this->assertFalse($policy->forceDelete($superAdmin, $page));

        foreach ([$admin, $employee] as $nonSuperAdmin) {
            $this->assertFalse($policy->viewAny($nonSuperAdmin));
            $this->assertFalse($policy->view($nonSuperAdmin, $page));
            $this->assertFalse($policy->update($nonSuperAdmin, $page));
            $this->assertFalse($policy->create($nonSuperAdmin));
            $this->assertFalse($policy->delete($nonSuperAdmin, $page));
            $this->assertFalse($policy->deleteAny($nonSuperAdmin));
            $this->assertFalse($policy->restore($nonSuperAdmin, $page));
            $this->assertFalse($policy->forceDelete($nonSuperAdmin, $page));
        }
    }

    public function test_super_admin_cannot_create_or_delete_via_setting_resource_even_with_gate_before(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $homePage = Page::factory()->home()->create();

        $this->actingAs($superAdmin);

        $this->assertSame(NavigationGroup::Settings, SettingResource::getNavigationGroup());
        $this->assertSame('Setting List', SettingResource::getNavigationLabel());
        $this->assertTrue(SettingResource::canAccess());
        $this->assertTrue(SettingResource::canViewAny());
        $this->assertTrue(SettingResource::canEdit($homePage));
        $this->assertFalse(SettingResource::canCreate());
        $this->assertFalse(SettingResource::canDelete($homePage));
        $this->assertFalse(SettingResource::canDeleteAny());
        $this->assertFalse(SettingResource::canForceDelete($homePage));
        $this->assertFalse(SettingResource::canForceDeleteAny());
        $this->assertFalse(SettingResource::canReplicate($homePage));
        $this->assertFalse(SettingResource::canRestore($homePage));
        $this->assertFalse(SettingResource::canRestoreAny());
    }

    public function test_guest_is_redirected_to_admin_login_when_visiting_settings(): void
    {
        $adminDomain = (string) config('app.admin_domain');
        $homePage = Page::factory()->home()->create();
        $footerPage = Page::factory()->footer()->create();
        $companyProfilePage = Page::factory()->companyProfile()->create();

        $this->get("http://{$adminDomain}/settings")
            ->assertRedirect("http://{$adminDomain}/login");

        $this->get("http://{$adminDomain}/settings/{$homePage->id}/edit")
            ->assertRedirect("http://{$adminDomain}/login");

        $this->get("http://{$adminDomain}/settings/{$footerPage->id}/edit")
            ->assertRedirect("http://{$adminDomain}/login");

        $this->get("http://{$adminDomain}/settings/{$companyProfilePage->id}/edit")
            ->assertRedirect("http://{$adminDomain}/login");
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function unauthorizedRoleProvider(): array
    {
        return [
            'admin role' => ['admin'],
            'employee role' => ['employee'],
            'user without role' => ['none'],
        ];
    }

    #[DataProvider('unauthorizedRoleProvider')]
    public function test_non_super_admin_users_receive_forbidden_for_settings_pages(string $roleState): void
    {
        $adminDomain = (string) config('app.admin_domain');
        $homePage = Page::factory()->home()->create();
        $footerPage = Page::factory()->footer()->create();
        $companyProfilePage = Page::factory()->companyProfile()->create();

        $user = match ($roleState) {
            'admin' => User::factory()->admin()->create(),
            'employee' => User::factory()->employee()->create(),
            default => User::factory()->create(),
        };

        $this->actingAs($user);

        $this->assertFalse(SettingResource::canAccess());
        $this->get("http://{$adminDomain}/settings")->assertForbidden();
        $this->get("http://{$adminDomain}/settings/{$homePage->id}/edit")->assertForbidden();
        $this->get("http://{$adminDomain}/settings/{$footerPage->id}/edit")->assertForbidden();
        $this->get("http://{$adminDomain}/settings/{$companyProfilePage->id}/edit")->assertForbidden();

        Livewire::test(ListSettings::class)->assertForbidden();
        Livewire::test(EditSetting::class, ['record' => $homePage->id])->assertForbidden();
        Livewire::test(EditSetting::class, ['record' => $footerPage->id])->assertForbidden();
        Livewire::test(EditSetting::class, ['record' => $companyProfilePage->id])->assertForbidden();
    }

    public function test_settings_create_route_returns_not_found_for_super_admin(): void
    {
        $adminDomain = (string) config('app.admin_domain');
        $superAdmin = User::factory()->superAdmin()->create();

        $this->actingAs($superAdmin)
            ->get("http://{$adminDomain}/settings/create")
            ->assertNotFound();
    }

    public function test_super_admin_can_view_setting_list_with_home_footer_and_company_profile_and_only_edit_action(): void
    {
        $adminDomain = (string) config('app.admin_domain');
        $superAdmin = User::factory()->superAdmin()->create();
        $homePage = Page::factory()->home()->create();
        $footerPage = Page::factory()->footer()->create();
        $companyProfilePage = Page::factory()->companyProfile()->create();

        $this->actingAs($superAdmin);

        $this->get("http://{$adminDomain}/settings")
            ->assertOk()
            ->assertSee('Settings', false)
            ->assertSee('Setting List', false)
            ->assertSeeLivewire(ListSettings::class);

        Livewire::test(ListSettings::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$homePage, $footerPage, $companyProfilePage])
            ->assertTableColumnFormattedStateSet('page', PageKey::Home->getLabel(), $homePage)
            ->assertTableColumnFormattedStateSet('page', PageKey::Footer->getLabel(), $footerPage)
            ->assertTableColumnFormattedStateSet('page', PageKey::CompanyProfile->getLabel(), $companyProfilePage)
            ->assertActionDoesNotExist(CreateAction::class)
            ->assertActionExists(TestAction::make(EditAction::class)->table($homePage))
            ->assertActionExists(TestAction::make(EditAction::class)->table($footerPage))
            ->assertActionExists(TestAction::make(EditAction::class)->table($companyProfilePage))
            ->assertActionDoesNotExist(TestAction::make(DeleteAction::class)->table($homePage))
            ->assertActionDoesNotExist(TestAction::make(DeleteBulkAction::class)->table()->bulk());
    }

    public function test_edit_setting_renders_only_matching_page_form_components(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $homePage = Page::factory()->home()->create();
        $footerPage = Page::factory()->footer()->create();
        $companyProfilePage = Page::factory()->companyProfile()->create();

        $this->actingAs($superAdmin);

        $homeComponent = Livewire::test(EditSetting::class, ['record' => $homePage->id])
            ->assertOk()
            ->assertSee('Edit Home');
        $homeFlatComponents = $homeComponent->instance()->getSchema('form')->getFlatComponents(withHidden: true);

        $this->assertArrayHasKey('homeHeroes', $homeFlatComponents);
        $this->assertArrayHasKey('portal_items', $homeFlatComponents);
        $this->assertArrayHasKey('edu_band.items', $homeFlatComponents);
        $this->assertArrayHasKey('testimonies.items', $homeFlatComponents);
        $this->assertArrayNotHasKey('email', $homeFlatComponents);
        $this->assertArrayNotHasKey('footer.navigation.title', $homeFlatComponents);
        $this->assertArrayNotHasKey('company_profile.banner.title', $homeFlatComponents);

        $footerComponent = Livewire::test(EditSetting::class, ['record' => $footerPage->id])
            ->assertOk()
            ->assertSee('Edit Footer');
        $footerFlatComponents = $footerComponent->instance()->getSchema('form')->getFlatComponents(withHidden: true);

        $this->assertArrayHasKey('email', $footerFlatComponents);
        $this->assertArrayHasKey('footer.contact.title', $footerFlatComponents);
        $this->assertArrayHasKey('footer.navigation.title', $footerFlatComponents);
        $this->assertArrayHasKey('footer.destinations.title', $footerFlatComponents);
        $this->assertArrayHasKey('footer.payment.methods', $footerFlatComponents);
        $this->assertArrayHasKey('footer.bottom.copyright_text', $footerFlatComponents);
        $this->assertArrayNotHasKey('homeHeroes', $footerFlatComponents);
        $this->assertArrayNotHasKey('portal_items', $footerFlatComponents);
        $this->assertArrayNotHasKey('edu_band.items', $footerFlatComponents);
        $this->assertArrayNotHasKey('testimonies.items', $footerFlatComponents);
        $this->assertArrayNotHasKey('company_profile.banner.title', $footerFlatComponents);

        $companyProfileComponent = Livewire::test(EditSetting::class, ['record' => $companyProfilePage->id])
            ->assertOk()
            ->assertSee('Edit Company Profile');
        $companyProfileFlatComponents = $companyProfileComponent->instance()->getSchema('form')->getFlatComponents(withHidden: true);

        $this->assertArrayHasKey('company_profile.banner.title', $companyProfileFlatComponents);
        $this->assertArrayHasKey('company_profile.story.title', $companyProfileFlatComponents);
        $this->assertArrayHasKey('story_image', $companyProfileFlatComponents);
        $this->assertArrayHasKey('company_profile.stats', $companyProfileFlatComponents);
        $this->assertArrayHasKey('company_profile.cards', $companyProfileFlatComponents);
        $this->assertArrayNotHasKey('homeHeroes', $companyProfileFlatComponents);
        $this->assertArrayNotHasKey('email', $companyProfileFlatComponents);
        $this->assertArrayNotHasKey('footer.navigation.title', $companyProfileFlatComponents);
    }

    public function test_super_admin_can_edit_contact_setting_from_footer_without_delete_action(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $setting = Setting::factory()->create();
        $footerPage = Page::factory()->footer()->create([
            'content' => [
                'navigation' => ['title' => 'Navigasi', 'items' => []],
                'destinations' => ['title' => 'Destinasi Populer', 'items' => []],
                'contact' => ['title' => 'Hubungi Kami', 'operating_hours' => null],
                'payment' => ['label' => null, 'methods' => []],
                'bottom' => ['copyright_text' => '© 2026 Renas Tour.', 'tagline' => null],
            ],
        ]);

        $this->actingAs($superAdmin);

        Livewire::test(EditSetting::class, ['record' => $footerPage->id])
            ->assertOk()
            ->assertActionDoesNotExist(DeleteAction::class)
            ->fillForm([
                'email' => 'care@renastour.id',
                'whatsapp' => '0813-9900-1122',
                'phone' => '+62 21-7788-9900',
                'address' => 'Jl. MH Thamrin No. 10, Jakarta Pusat',
                'maps' => 'https://maps.google.com/?q=Thamrin+Jakarta',
                'about_us' => 'Layanan wisata Asia terpercaya untuk keluarga dan perusahaan.',
            ])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertNotified();

        $this->assertDatabaseHas(Setting::class, [
            'id' => $setting->id,
            'email' => 'care@renastour.id',
            'whatsapp' => '0813-9900-1122',
            'phone' => '+62 21-7788-9900',
            'address' => 'Jl. MH Thamrin No. 10, Jakarta Pusat',
            'maps' => 'https://maps.google.com/?q=Thamrin+Jakarta',
            'about_us' => 'Layanan wisata Asia terpercaya untuk keluarga dan perusahaan.',
            'update_by' => $superAdmin->id,
        ]);
        $this->assertSame($superAdmin->id, $footerPage->refresh()->update_by);
    }

    /**
     * @return array<string, array{0: array<string, mixed>, 1: array<string, string>}>
     */
    public static function invalidSettingDataProvider(): array
    {
        return [
            'email required' => [['email' => ''], ['email' => 'required']],
            'email invalid' => [['email' => 'not-an-email'], ['email' => 'email']],
            'whatsapp required' => [['whatsapp' => ''], ['whatsapp' => 'required']],
            'whatsapp too long' => [['whatsapp' => str_repeat('8', 31)], ['whatsapp' => 'max']],
            'phone too long' => [['phone' => str_repeat('2', 31)], ['phone' => 'max']],
            'address required' => [['address' => ''], ['address' => 'required']],
            'maps non http scheme' => [['maps' => 'javascript:alert(1)'], ['maps' => 'url']],
            'about_us required' => [['about_us' => ''], ['about_us' => 'required']],
        ];
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @param  array<string, string>  $expectedErrors
     */
    #[DataProvider('invalidSettingDataProvider')]
    public function test_edit_setting_validates_input(array $overrides, array $expectedErrors): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        Setting::factory()->create();
        $footerPage = Page::factory()->footer()->create();

        $this->actingAs($superAdmin);

        Livewire::test(EditSetting::class, ['record' => $footerPage->id])
            ->fillForm([
                ...SettingService::DEFAULT_ATTRIBUTES,
                ...$overrides,
            ])
            ->call('save')
            ->assertHasFormErrors($expectedErrors)
            ->assertNotNotified();
    }

    public function test_home_page_displays_saved_settings_with_single_query_and_sanitizes_unsafe_values(): void
    {
        $mainDomain = (string) config('app.domain');

        Setting::factory()->create([
            'email' => 'support@renastour.id',
            'whatsapp' => '0813-9900-1122',
            'phone' => '+62 21-7788-9900',
            'address' => 'Jl. MH Thamrin No. 10',
            'maps' => 'javascript:alert(1)',
            'about_us' => 'Profil <script>alert(1)</script> Renas Tour',
        ]);

        DB::flushQueryLog();
        DB::enableQueryLog();

        $response = $this->get("http://{$mainDomain}/");

        $settingsQueries = array_filter(
            DB::getQueryLog(),
            static fn (array $entry): bool => str_contains((string) $entry['query'], 'settings'),
        );
        DB::disableQueryLog();

        $response->assertOk();
        $response->assertSee('https://wa.me/6281399001122?text=Halo%20Renas%20Tour%2C%20saya%20ingin%20konsultasi%20tour.', false);
        $response->assertSee('"email":"support@renastour.id"', false);
        $response->assertSee('"maps":null', false);
        $response->assertDontSee('<script>alert(1)</script>', false);
        $this->assertCount(1, $settingsQueries);
    }

    public function test_home_page_uses_default_settings_when_table_is_empty(): void
    {
        $mainDomain = (string) config('app.domain');

        $response = $this->get("http://{$mainDomain}/");

        $response->assertOk();
        $response->assertSee('https://wa.me/6281288009911?text=Halo%20Renas%20Tour%2C%20saya%20ingin%20konsultasi%20tour.', false);
        $response->assertSee('"email":"halo@renastour.id"', false);
    }
}
