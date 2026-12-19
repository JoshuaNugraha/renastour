<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\NavigationGroup;
use App\Filament\Resources\Tours\Pages\CreateTour;
use App\Filament\Resources\Tours\Pages\EditTour;
use App\Filament\Resources\Tours\Pages\ListTours;
use App\Filament\Resources\Tours\RelationManagers\ItinerariesRelationManager;
use App\Filament\Resources\Tours\RelationManagers\VariantsRelationManager;
use App\Filament\Resources\Tours\TourResource;
use App\Models\Itinerary;
use App\Models\Tour;
use App\Models\TourCategory;
use App\Models\TourVariant;
use App\Models\User;
use App\Policies\ItineraryPolicy;
use App\Policies\TourPolicy;
use App\Policies\TourVariantPolicy;
use App\Services\ItineraryService;
use App\Services\TourService;
use App\Services\TourVariantService;
use Database\Seeders\TourVariantSeeder;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Filament\Support\Authorization\DenyResponse;
use Filament\Tables\Enums\RecordActionsPosition;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class TourResourceTest extends TestCase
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

    public function test_tour_and_tour_variant_policies_allow_all_backoffice_roles_and_block_deleting_transacted_records(): void
    {
        $tourPolicy = new TourPolicy;
        $variantPolicy = new TourVariantPolicy;

        $customer = User::factory()->create();
        $freeTour = Tour::factory()->create();
        $freeVariant = TourVariant::factory()->create(['tour_id' => $freeTour->id]);

        $transactedTour = Tour::factory()->create();
        $transactedVariant = TourVariant::factory()->create(['tour_id' => $transactedTour->id]);
        $this->createInvoiceForTour($customer, $transactedTour, $transactedVariant);

        $superAdmin = User::factory()->superAdmin()->create();
        $admin = User::factory()->admin()->create();
        $employee = User::factory()->employee()->create();
        $unassignedUser = User::factory()->create();

        foreach ([$superAdmin, $admin, $employee] as $backofficeUser) {
            $this->assertTrue($tourPolicy->viewAny($backofficeUser));
            $this->assertTrue($tourPolicy->view($backofficeUser, $freeTour));
            $this->assertTrue($tourPolicy->create($backofficeUser));
            $this->assertTrue($tourPolicy->update($backofficeUser, $freeTour));
            $this->assertTrue($tourPolicy->deleteAny($backofficeUser));
            $this->assertTrue($tourPolicy->delete($backofficeUser, $freeTour));
            $this->assertFalse($tourPolicy->restore($backofficeUser, $freeTour));
            $this->assertFalse($tourPolicy->forceDelete($backofficeUser, $freeTour));

            $tourDeleteResponse = $tourPolicy->delete($backofficeUser, $transactedTour);
            $this->assertInstanceOf(DenyResponse::class, $tourDeleteResponse);
            $this->assertTrue($tourDeleteResponse->denied());

            $this->assertTrue($variantPolicy->viewAny($backofficeUser));
            $this->assertTrue($variantPolicy->view($backofficeUser, $freeVariant));
            $this->assertTrue($variantPolicy->create($backofficeUser));
            $this->assertTrue($variantPolicy->update($backofficeUser, $freeVariant));
            $this->assertTrue($variantPolicy->deleteAny($backofficeUser));
            $this->assertTrue($variantPolicy->delete($backofficeUser, $freeVariant));
            $this->assertFalse($variantPolicy->restore($backofficeUser, $freeVariant));
            $this->assertFalse($variantPolicy->forceDelete($backofficeUser, $freeVariant));

            $variantDeleteResponse = $variantPolicy->delete($backofficeUser, $transactedVariant);
            $this->assertInstanceOf(DenyResponse::class, $variantDeleteResponse);
            $this->assertTrue($variantDeleteResponse->denied());
        }

        $this->assertFalse($tourPolicy->viewAny($unassignedUser));
        $this->assertFalse($tourPolicy->create($unassignedUser));
        $this->assertFalse($tourPolicy->update($unassignedUser, $freeTour));
        $this->assertFalse($tourPolicy->delete($unassignedUser, $freeTour));

        $this->assertFalse($variantPolicy->viewAny($unassignedUser));
        $this->assertFalse($variantPolicy->create($unassignedUser));
        $this->assertFalse($variantPolicy->update($unassignedUser, $freeVariant));
        $this->assertFalse($variantPolicy->delete($unassignedUser, $freeVariant));
    }

    public function test_guest_is_redirected_and_unassigned_user_is_forbidden_for_tours(): void
    {
        $adminDomain = (string) config('app.admin_domain');
        $tour = Tour::factory()->create();

        $this->get("http://{$adminDomain}/tour-list")
            ->assertRedirect("http://{$adminDomain}/login");
        $this->get("http://{$adminDomain}/tour-list/create")
            ->assertRedirect("http://{$adminDomain}/login");
        $this->get("http://{$adminDomain}/tour-list/{$tour->id}/edit")
            ->assertRedirect("http://{$adminDomain}/login");

        $userWithoutRole = User::factory()->create();
        $this->actingAs($userWithoutRole);

        $this->assertFalse(TourResource::canAccess());
        $this->get("http://{$adminDomain}/tour-list")->assertForbidden();
        $this->get("http://{$adminDomain}/tour-list/create")->assertForbidden();
        $this->get("http://{$adminDomain}/tour-list/{$tour->id}/edit")->assertForbidden();

        Livewire::test(ListTours::class)->assertForbidden();
        Livewire::test(CreateTour::class)->assertForbidden();
        Livewire::test(EditTour::class, ['record' => $tour->id])->assertForbidden();
    }

    #[DataProvider('backofficeRoleProvider')]
    public function test_all_backoffice_roles_can_view_and_crud_tours_from_database(string $roleState): void
    {
        $this->seed(TourVariantSeeder::class);

        $adminDomain = (string) config('app.admin_domain');
        $user = $this->createUserForRole($roleState);
        $category = TourCategory::query()->where('slug', 'singapore')->firstOrFail();
        $this->actingAs($user);

        $this->assertSame(NavigationGroup::Tours, TourResource::getNavigationGroup());
        $this->assertSame('Tour List', TourResource::getNavigationLabel());
        $this->assertSame(2, TourResource::getNavigationSort());

        $this->get("http://{$adminDomain}/tour-list")
            ->assertOk()
            ->assertSee('Tours', false)
            ->assertSee('Tour Categories', false)
            ->assertSee('Tour List', false)
            ->assertSeeLivewire(ListTours::class);

        $seededTours = Tour::query()->active()->get();

        $listComponent = Livewire::test(ListTours::class)
            ->assertOk()
            ->assertTableColumnDoesNotExist('duration')
            ->assertSeeHtml('fi-ta-header-cell fi-align-end')
            ->assertSee('Action')
            ->assertCanSeeTableRecords($seededTours);

        $this->assertSame('Action', $listComponent->instance()->getTable()->getRecordActionsColumnLabel());
        $this->assertSame(RecordActionsPosition::AfterColumns, $listComponent->instance()->getTable()->getRecordActionsPosition());

        Livewire::test(CreateTour::class)
            ->fillForm([
                'category_id' => $category->id,
                'code' => 'rns-sg-099',
                'name' => 'Singapore Family Fun 4H3M',
                'slug' => 'singapore-family-fun-4h3m',
                'place_from' => 'Jakarta',
                'place_to' => 'Singapore',
                'description' => 'Paket keluarga ke Singapura.',
                'is_active' => true,
                'date_from' => '2027-04-10',
                'date_to' => '2027-04-13',
                'day' => 4,
                'night' => 3,
                'price_adult' => 9100000,
                'price_child' => 7500000,
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertNotified();

        $createdTour = Tour::query()->where('code', 'RNS-SG-099')->firstOrFail();
        $this->assertSame('Singapore Family Fun 4H3M', $createdTour->name);
        $this->assertTrue($createdTour->is_active);
        $this->assertSame($user->id, $createdTour->create_by);

        Livewire::test(EditTour::class, ['record' => $createdTour->id])
            ->fillForm([
                'name' => 'Singapore Family Fun Deluxe 4H3M',
                'price_adult' => 9500000,
            ])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertNotified();

        $createdTour->refresh();
        $this->assertSame('Singapore Family Fun Deluxe 4H3M', $createdTour->name);
        $this->assertSame('9500000.00', $createdTour->price_adult);
        $this->assertSame($user->id, $createdTour->update_by);

        Livewire::test(ListTours::class)
            ->callAction(TestAction::make(DeleteAction::class)->table($createdTour))
            ->assertNotified();

        $this->assertDatabaseMissing(Tour::class, ['id' => $createdTour->id]);
    }

    public function test_tour_form_has_no_has_variants_toggle_and_can_be_created_without_default_dates_or_prices(): void
    {
        $admin = User::factory()->admin()->create();
        $category = TourCategory::factory()->create();

        $this->actingAs($admin);

        Livewire::test(CreateTour::class)
            ->assertSchemaComponentDoesNotExist('has_variants')
            ->fillForm([
                'category_id' => $category->id,
                'code' => 'RNS-JP-100',
                'name' => 'Japan Multi Departure',
                'slug' => 'japan-multi-departure',
                'place_from' => 'Jakarta',
                'place_to' => 'Tokyo & Osaka, Japan',
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertNotified();

        $createdTour = Tour::query()->where('code', 'RNS-JP-100')->firstOrFail();
        $this->assertNull($createdTour->date_from);
        $this->assertNull($createdTour->price_adult);

        $tourWithVariant = Tour::factory()->create();
        TourVariant::factory()->create(['tour_id' => $tourWithVariant->id]);

        Livewire::test(ListTours::class)
            ->filterTable('variants', true)
            ->assertCanSeeTableRecords([$tourWithVariant])
            ->assertCanNotSeeTableRecords([$createdTour])
            ->filterTable('variants', false)
            ->assertCanSeeTableRecords([$createdTour])
            ->assertCanNotSeeTableRecords([$tourWithVariant]);
    }

    public function test_active_and_inactive_tours_are_separated_into_distinct_tabs_and_can_be_toggled(): void
    {
        $employee = User::factory()->employee()->create();
        $activeTour = Tour::factory()->create(['is_active' => true]);
        $inactiveTour = Tour::factory()->inactive()->create();

        $this->actingAs($employee);

        $listComponent = Livewire::test(ListTours::class)
            ->assertSet('activeTab', 'active')
            ->assertCanSeeTableRecords([$activeTour])
            ->assertCanNotSeeTableRecords([$inactiveTour]);

        $listComponent
            ->callAction(TestAction::make('deactivate')->table($activeTour))
            ->assertNotified();

        $this->assertFalse($activeTour->refresh()->is_active);
        $this->assertSame($employee->id, $activeTour->update_by);

        $listComponent
            ->assertCanNotSeeTableRecords([$activeTour])
            ->set('activeTab', 'inactive')
            ->assertCanSeeTableRecords([$activeTour, $inactiveTour])
            ->callAction(TestAction::make('activate')->table($activeTour))
            ->assertNotified();

        $this->assertTrue($activeTour->refresh()->is_active);

        $listComponent
            ->assertCanNotSeeTableRecords([$activeTour])
            ->assertCanSeeTableRecords([$inactiveTour])
            ->set('activeTab', 'active')
            ->assertCanSeeTableRecords([$activeTour])
            ->assertCanNotSeeTableRecords([$inactiveTour]);
    }

    public function test_tour_with_transaction_cannot_be_deleted_even_by_super_admin_and_can_only_be_deactivated(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $customer = User::factory()->create();

        $transactedTour = Tour::factory()->create(['is_active' => true]);
        $deletableTour = Tour::factory()->create(['is_active' => true]);
        $this->createInvoiceForTour($customer, $transactedTour);

        $this->actingAs($superAdmin);

        $this->assertFalse(TourResource::canDelete($transactedTour));
        $this->assertTrue(TourResource::canDelete($deletableTour));
        $this->assertFalse(app(TourService::class)->delete($transactedTour));
        $this->assertFalse((bool) $transactedTour->delete());
        $this->assertDatabaseHas(Tour::class, ['id' => $transactedTour->id]);

        Livewire::test(ListTours::class)
            ->assertActionHidden(TestAction::make(DeleteAction::class)->table($transactedTour))
            ->assertActionVisible(TestAction::make('deactivate')->table($transactedTour))
            ->assertActionVisible(TestAction::make(DeleteAction::class)->table($deletableTour))
            ->selectTableRecords([$transactedTour->id, $deletableTour->id])
            ->callAction(TestAction::make(DeleteBulkAction::class)->table()->bulk());

        $this->assertDatabaseHas(Tour::class, ['id' => $transactedTour->id]);
        $this->assertDatabaseMissing(Tour::class, ['id' => $deletableTour->id]);

        Livewire::test(EditTour::class, ['record' => $transactedTour->id])
            ->assertActionHidden(DeleteAction::class)
            ->assertActionVisible('deactivate')
            ->callAction('deactivate')
            ->assertNotified();

        $this->assertFalse($transactedTour->refresh()->is_active);

        Livewire::test(ListTours::class)
            ->assertCanNotSeeTableRecords([$transactedTour])
            ->set('activeTab', 'inactive')
            ->assertCanSeeTableRecords([$transactedTour]);
    }

    public function test_tour_with_variant_transaction_or_promo_cannot_be_deleted(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $customer = User::factory()->create();

        $tourWithVariantTransaction = Tour::factory()->create();
        $variantWithInvoice = TourVariant::factory()->create(['tour_id' => $tourWithVariantTransaction->id]);
        $this->createInvoiceForTour($customer, $tourWithVariantTransaction, $variantWithInvoice);

        $tourWithPromo = Tour::factory()->create();
        DB::table('promos')->insert([
            'name' => 'Promo Akhir Tahun',
            'code' => 'PROMO-2026',
            'tour_id' => $tourWithPromo->id,
            'discount_amount' => 500000,
            'discount_type' => 'fixed',
            'is_stackable' => false,
            'has_media' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($superAdmin);

        $this->assertFalse(TourResource::canDelete($tourWithVariantTransaction));
        $this->assertFalse(app(TourService::class)->delete($tourWithVariantTransaction));
        $this->assertDatabaseHas(Tour::class, ['id' => $tourWithVariantTransaction->id]);

        $this->assertFalse(TourResource::canDelete($tourWithPromo));
        $this->assertFalse(app(TourService::class)->delete($tourWithPromo));
        $this->assertDatabaseHas(Tour::class, ['id' => $tourWithPromo->id]);
    }

    public function test_variants_relation_manager_supports_crud_status_toggle_and_blocks_deleting_transacted_variant(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $customer = User::factory()->create();

        $tour = Tour::factory()->create();
        $deletableVariant = TourVariant::factory()->create([
            'tour_id' => $tour->id,
            'code' => 'RNS-VAR-FREE-01',
            'is_active' => true,
        ]);
        $transactedVariant = TourVariant::factory()->create([
            'tour_id' => $tour->id,
            'code' => 'RNS-VAR-PAID-01',
            'is_active' => true,
        ]);
        $this->createInvoiceForTour($customer, $tour, $transactedVariant);

        $this->actingAs($superAdmin);

        $relationComponent = Livewire::test(VariantsRelationManager::class, [
            'ownerRecord' => $tour,
            'pageClass' => EditTour::class,
        ])
            ->assertOk()
            ->assertCanSeeTableRecords([$deletableVariant, $transactedVariant])
            ->assertActionVisible(TestAction::make(DeleteAction::class)->table($deletableVariant))
            ->assertActionHidden(TestAction::make(DeleteAction::class)->table($transactedVariant))
            ->assertActionVisible(TestAction::make('deactivate')->table($transactedVariant));

        $relationComponent
            ->callAction(TestAction::make(CreateAction::class)->table(), data: [
                'code' => 'rns-var-new-01',
                'is_active' => true,
                'date_from' => '2027-05-01',
                'date_to' => '2027-05-04',
                'day' => 4,
                'night' => 3,
                'price_adult' => 9200000,
                'price_child' => 7600000,
                'quota' => 12,
            ])
            ->assertHasNoFormErrors()
            ->assertNotified();

        $createdVariant = TourVariant::query()->where('code', 'RNS-VAR-NEW-01')->firstOrFail();
        $this->assertSame(3, $tour->variants()->count());
        $this->assertSame($superAdmin->id, $createdVariant->create_by);
        $this->assertSame(12, $createdVariant->quota);

        $relationComponent
            ->callAction(TestAction::make(EditAction::class)->table($createdVariant), data: [
                'code' => 'RNS-VAR-NEW-01',
                'is_active' => true,
                'date_from' => '2027-05-02',
                'date_to' => '2027-05-05',
                'day' => 4,
                'night' => 3,
                'price_adult' => 9400000,
                'price_child' => 7800000,
                'quota' => 15,
            ])
            ->assertHasNoFormErrors()
            ->assertNotified();

        $this->assertSame(15, $createdVariant->refresh()->quota);
        $this->assertSame($superAdmin->id, $createdVariant->update_by);

        $this->assertFalse(app(TourVariantService::class)->delete($transactedVariant));
        $this->assertFalse((bool) $transactedVariant->delete());
        $this->assertDatabaseHas(TourVariant::class, ['id' => $transactedVariant->id]);

        $relationComponent
            ->callAction(TestAction::make('deactivate')->table($transactedVariant))
            ->assertNotified();

        $this->assertFalse($transactedVariant->refresh()->is_active);

        $relationComponent
            ->filterTable('is_active', false)
            ->assertCanSeeTableRecords([$transactedVariant])
            ->assertCanNotSeeTableRecords([$deletableVariant, $createdVariant])
            ->resetTableFilters()
            ->callAction(TestAction::make('activate')->table($transactedVariant))
            ->assertNotified();

        $this->assertTrue($transactedVariant->refresh()->is_active);

        $relationComponent
            ->selectTableRecords([$deletableVariant->id, $transactedVariant->id])
            ->callAction(TestAction::make(DeleteBulkAction::class)->table()->bulk());

        $this->assertDatabaseMissing(TourVariant::class, ['id' => $deletableVariant->id]);
        $this->assertDatabaseHas(TourVariant::class, ['id' => $transactedVariant->id]);
    }

    public function test_edit_tour_separates_detail_variants_and_itinerary_into_tabs(): void
    {
        $admin = User::factory()->admin()->create();
        $tour = Tour::factory()->create();
        TourVariant::factory()->create(['tour_id' => $tour->id]);
        Itinerary::factory()->create(['tour_id' => $tour->id, 'day' => 1]);

        $this->actingAs($admin);

        $editComponent = Livewire::test(EditTour::class, ['record' => $tour->id])
            ->assertOk()
            ->assertSee('Detail Tour')
            ->assertSee('Tour Variants')
            ->assertSee('Itinerary');

        $pageInstance = $editComponent->instance();
        $this->assertTrue($pageInstance->hasCombinedRelationManagerTabsWithContent());
        $this->assertSame(['', 'variants', 'itineraries'], array_keys($pageInstance->getTabComponents()));

        $editComponent
            ->set('activeRelationManager', 'variants')
            ->assertSeeHtml('VariantsRelationManager')
            ->set('activeRelationManager', 'itineraries')
            ->assertSeeHtml('ItinerariesRelationManager');
    }

    public function test_itinerary_policy_and_relation_manager_support_full_crud_filtering_and_cross_tour_protection(): void
    {
        $policy = new ItineraryPolicy;
        $superAdmin = User::factory()->superAdmin()->create();
        $admin = User::factory()->admin()->create();
        $employee = User::factory()->employee()->create();
        $unassignedUser = User::factory()->create();

        $tour = Tour::factory()->create([
            'name' => 'Japan Golden Route 5H4M',
            'slug' => 'japan-golden-route-5h4m',
            'is_active' => true,
        ]);
        $ownerVariant = TourVariant::factory()->create([
            'tour_id' => $tour->id,
            'code' => 'RNS-JP-VAR-01',
            'is_active' => true,
        ]);
        $otherTour = Tour::factory()->create();
        $foreignVariant = TourVariant::factory()->create([
            'tour_id' => $otherTour->id,
            'code' => 'RNS-FOREIGN-01',
        ]);

        $existingItinerary = Itinerary::factory()->create([
            'tour_id' => $tour->id,
            'tour_variant_id' => null,
            'day' => 1,
            'title' => 'Tiba di Tokyo Narita',
            'description' => 'Penjemputan bandara dan check-in hotel.',
        ]);

        foreach ([$superAdmin, $admin, $employee] as $backofficeUser) {
            $this->assertTrue($policy->viewAny($backofficeUser));
            $this->assertTrue($policy->view($backofficeUser, $existingItinerary));
            $this->assertTrue($policy->create($backofficeUser));
            $this->assertTrue($policy->update($backofficeUser, $existingItinerary));
            $this->assertTrue($policy->delete($backofficeUser, $existingItinerary));
            $this->assertTrue($policy->deleteAny($backofficeUser));
            $this->assertFalse($policy->restore($backofficeUser, $existingItinerary));
            $this->assertFalse($policy->forceDelete($backofficeUser, $existingItinerary));
        }

        $this->assertFalse($policy->viewAny($unassignedUser));
        $this->assertFalse($policy->create($unassignedUser));
        $this->assertFalse($policy->update($unassignedUser, $existingItinerary));
        $this->assertFalse($policy->delete($unassignedUser, $existingItinerary));

        $this->actingAs($employee);

        $relationComponent = Livewire::test(ItinerariesRelationManager::class, [
            'ownerRecord' => $tour,
            'pageClass' => EditTour::class,
        ])
            ->assertOk()
            ->assertCanSeeTableRecords([$existingItinerary]);

        $relationComponent
            ->callAction(TestAction::make(CreateAction::class)->table(), data: [
                'day' => 2,
                'tour_variant_id' => null,
                'title' => 'Asakusa Sensoji & Shibuya Crossing',
                'description' => 'Wisata sejarah di Asakusa dan belanja sore di Shibuya.',
            ])
            ->assertHasNoFormErrors()
            ->assertNotified();

        $createdDefaultItinerary = Itinerary::query()
            ->where('tour_id', $tour->id)
            ->where('day', 2)
            ->firstOrFail();
        $this->assertNull($createdDefaultItinerary->tour_variant_id);
        $this->assertSame($employee->id, $createdDefaultItinerary->create_by);

        $relationComponent
            ->callAction(TestAction::make(CreateAction::class)->table(), data: [
                'day' => 3,
                'tour_variant_id' => $ownerVariant->id,
                'title' => 'Gunung Fuji & Lake Kawaguchiko',
                'description' => 'Khusus jadwal varian utama.',
            ])
            ->assertHasNoFormErrors()
            ->assertNotified();

        $createdVariantItinerary = Itinerary::query()
            ->where('tour_id', $tour->id)
            ->where('tour_variant_id', $ownerVariant->id)
            ->where('day', 3)
            ->firstOrFail();

        Livewire::test(ItinerariesRelationManager::class, [
            'ownerRecord' => $tour,
            'pageClass' => EditTour::class,
        ])
            ->callAction(TestAction::make(CreateAction::class)->table(), data: [
                'day' => 0,
                'tour_variant_id' => $foreignVariant->id,
                'title' => '',
            ])
            ->assertHasFormErrors([
                'day' => 'min',
                'tour_variant_id' => 'in',
                'title' => 'required',
            ]);

        $crossTourExceptionThrown = false;

        try {
            app(ItineraryService::class)->create($tour, [
                'day' => 4,
                'tour_variant_id' => $foreignVariant->id,
                'title' => 'Invalid Foreign Variant',
            ]);
        } catch (InvalidArgumentException) {
            $crossTourExceptionThrown = true;
        }

        $this->assertTrue($crossTourExceptionThrown);

        $relationComponent
            ->filterTable('scope', 'default')
            ->assertCanSeeTableRecords([$existingItinerary, $createdDefaultItinerary])
            ->assertCanNotSeeTableRecords([$createdVariantItinerary])
            ->filterTable('scope', (string) $ownerVariant->id)
            ->assertCanSeeTableRecords([$createdVariantItinerary])
            ->assertCanNotSeeTableRecords([$existingItinerary, $createdDefaultItinerary])
            ->resetTableFilters();

        $relationComponent
            ->callAction(TestAction::make(EditAction::class)->table($createdDefaultItinerary), data: [
                'day' => 2,
                'tour_variant_id' => null,
                'title' => 'Asakusa Sensoji, Skytree & Shibuya',
                'description' => 'Rute hari kedua diperbarui.',
            ])
            ->assertHasNoFormErrors()
            ->assertNotified();

        $this->assertSame('Asakusa Sensoji, Skytree & Shibuya', $createdDefaultItinerary->refresh()->title);
        $this->assertSame($employee->id, $createdDefaultItinerary->update_by);

        $mainDomain = (string) config('app.domain');
        $this->get("http://{$mainDomain}/tour-detail/{$tour->slug}")
            ->assertOk()
            ->assertSee('Gunung Fuji &amp; Lake Kawaguchiko', false);

        $relationComponent
            ->callAction(TestAction::make(DeleteAction::class)->table($createdVariantItinerary))
            ->assertNotified();

        $this->assertDatabaseMissing(Itinerary::class, ['id' => $createdVariantItinerary->id]);

        $relationComponent
            ->selectTableRecords([$existingItinerary->id, $createdDefaultItinerary->id])
            ->callAction(TestAction::make(DeleteBulkAction::class)->table()->bulk());

        $this->assertDatabaseMissing(Itinerary::class, ['id' => $existingItinerary->id]);
        $this->assertDatabaseMissing(Itinerary::class, ['id' => $createdDefaultItinerary->id]);
    }

    /**
     * @return array<string, array{0: array<string, mixed>, 1: array<string, string>}>
     */
    public static function invalidTourDataProvider(): array
    {
        return [
            'missing required identity fields' => [
                [
                    'category_id' => null,
                    'code' => '',
                    'name' => '',
                    'slug' => '',
                    'place_from' => '',
                    'place_to' => '',
                ],
                [
                    'category_id' => 'required',
                    'code' => 'required',
                    'name' => 'required',
                    'slug' => 'required',
                    'place_from' => 'required',
                    'place_to' => 'required',
                ],
            ],
            'date_to missing when date_from provided' => [
                [
                    'code' => 'RNS-HALF-DATE',
                    'name' => 'Tour Tanggal Tidak Lengkap',
                    'slug' => 'tour-tanggal-tidak-lengkap',
                    'place_from' => 'Jakarta',
                    'place_to' => 'Singapore',
                    'date_from' => '2027-06-20',
                    'date_to' => null,
                ],
                [
                    'date_to' => 'required',
                ],
            ],
            'date_to before date_from' => [
                [
                    'code' => 'RNS-BAD-DATE',
                    'name' => 'Tour Tanggal Salah',
                    'slug' => 'tour-tanggal-salah',
                    'place_from' => 'Jakarta',
                    'place_to' => 'Singapore',
                    'date_from' => '2027-06-20',
                    'date_to' => '2027-06-18',
                    'day' => 3,
                    'night' => 2,
                    'price_adult' => 7000000,
                ],
                [
                    'date_to' => 'after_or_equal',
                ],
            ],
            'duplicate code name and slug' => [
                [
                    'code' => 'RNS-DUP-001',
                    'name' => 'Tour Duplikat',
                    'slug' => 'tour-duplikat',
                    'place_from' => 'Jakarta',
                    'place_to' => 'Singapore',
                ],
                [
                    'code' => 'unique',
                    'name' => 'unique',
                    'slug' => 'unique',
                ],
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @param  array<string, string>  $expectedErrors
     */
    #[DataProvider('invalidTourDataProvider')]
    public function test_create_tour_validates_input(array $overrides, array $expectedErrors): void
    {
        $admin = User::factory()->admin()->create();
        $category = TourCategory::factory()->create();
        Tour::factory()->create([
            'category_id' => $category->id,
            'code' => 'RNS-DUP-001',
            'name' => 'Tour Duplikat',
            'slug' => 'tour-duplikat',
        ]);

        $this->actingAs($admin);

        Livewire::test(CreateTour::class)
            ->fillForm([
                'category_id' => $category->id,
                ...$overrides,
            ])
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

    private function createInvoiceForTour(User $customer, Tour $tour, ?TourVariant $tourVariant = null): void
    {
        DB::table('invoices')->insert([
            'no_form' => 'INV-'.strtoupper(fake()->unique()->bothify('####-????')),
            'invoice_datetime' => now(),
            'user_id' => $customer->id,
            'tour_id' => $tour->id,
            'tour_variant_id' => $tourVariant?->id,
            'total_adult' => 2,
            'total_child' => 0,
            'price_adult' => 8900000,
            'price_child' => 0,
            'status' => 'paid',
            'total_amount' => 17800000,
            'subtotal_amount' => 17800000,
            'outstanding_amount' => 0,
            'payment_amount' => 17800000,
            'return_amount' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
