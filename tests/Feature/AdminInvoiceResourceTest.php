<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\BillStatus;
use App\Enums\Gender;
use App\Enums\InvoiceStatus;
use App\Enums\MidtransTransactionStatus;
use App\Enums\NavigationGroup;
use App\Enums\PassengerType;
use App\Filament\Resources\Invoices\InvoiceResource;
use App\Filament\Resources\Invoices\Pages\ListInvoices;
use App\Filament\Resources\Invoices\Pages\ViewInvoice;
use App\Filament\Resources\Invoices\RelationManagers\DetailsRelationManager;
use App\Models\Bill;
use App\Models\Invoice;
use App\Models\InvoiceDetail;
use App\Models\Tour;
use App\Models\TourVariant;
use App\Models\User;
use App\Policies\InvoiceDetailPolicy;
use App\Policies\InvoicePolicy;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Filament\Tables\Enums\RecordActionsPosition;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminInvoiceResourceTest extends TestCase
{
    use RefreshDatabase;

    private const string TEST_CLIENT_KEY = 'SB-Mid-client-admin-test';

    private const string TEST_SERVER_KEY = 'SB-Mid-server-admin-test';

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        config()->set('midtrans.client_key', self::TEST_CLIENT_KEY);
        config()->set('midtrans.server_key', self::TEST_SERVER_KEY);
        config()->set('midtrans.signature_secret_key', '');
        config()->set('midtrans.is_production', false);
        config()->set('midtrans.api_base_url', null);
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

    public function test_invoice_and_invoice_detail_policies_enforce_role_and_ownership_matrix(): void
    {
        $invoicePolicy = new InvoicePolicy;
        $detailPolicy = new InvoiceDetailPolicy;

        $ownerCustomer = User::factory()->customer()->create();
        $otherCustomer = User::factory()->customer()->create();
        $unverifiedCustomer = User::factory()->customer()->unverified()->create();
        $unassignedUser = User::factory()->create();

        $invoice = Invoice::factory()->create(['user_id' => $ownerCustomer->id]);
        $detail = InvoiceDetail::factory()->create(['invoice_id' => $invoice->id]);

        foreach (['super_admin', 'admin', 'employee'] as $roleState) {
            $backofficeUser = $this->createUserForRole($roleState);

            $this->assertTrue($invoicePolicy->viewAny($backofficeUser));
            $this->assertTrue($invoicePolicy->view($backofficeUser, $invoice));
            $this->assertTrue($invoicePolicy->refreshPaymentStatus($backofficeUser, $invoice));
            $this->assertFalse($invoicePolicy->create($backofficeUser));
            $this->assertFalse($invoicePolicy->update($backofficeUser, $invoice));
            $this->assertFalse($invoicePolicy->delete($backofficeUser, $invoice));
            $this->assertFalse($invoicePolicy->deleteAny($backofficeUser));
            $this->assertFalse($invoicePolicy->restore($backofficeUser, $invoice));
            $this->assertFalse($invoicePolicy->forceDelete($backofficeUser, $invoice));

            $this->assertTrue($detailPolicy->viewAny($backofficeUser));
            $this->assertTrue($detailPolicy->view($backofficeUser, $detail));
            $this->assertFalse($detailPolicy->create($backofficeUser));
            $this->assertFalse($detailPolicy->update($backofficeUser, $detail));
            $this->assertFalse($detailPolicy->delete($backofficeUser, $detail));
        }

        // Verified owner customer can view own invoice and detail, but cannot refresh or mutate.
        $this->assertTrue($invoicePolicy->viewAny($ownerCustomer));
        $this->assertTrue($invoicePolicy->view($ownerCustomer, $invoice));
        $this->assertFalse($invoicePolicy->refreshPaymentStatus($ownerCustomer, $invoice));
        $this->assertFalse($invoicePolicy->create($ownerCustomer));
        $this->assertFalse($invoicePolicy->update($ownerCustomer, $invoice));
        $this->assertFalse($invoicePolicy->delete($ownerCustomer, $invoice));
        $this->assertTrue($detailPolicy->viewAny($ownerCustomer));
        $this->assertTrue($detailPolicy->view($ownerCustomer, $detail));

        // Another verified customer cannot view someone else's invoice or detail.
        $this->assertFalse($invoicePolicy->view($otherCustomer, $invoice));
        $this->assertFalse($invoicePolicy->refreshPaymentStatus($otherCustomer, $invoice));
        $this->assertFalse($detailPolicy->view($otherCustomer, $detail));

        // Unverified customer and unassigned user are denied everything.
        foreach ([$unverifiedCustomer, $unassignedUser] as $deniedUser) {
            $this->assertFalse($invoicePolicy->viewAny($deniedUser));
            $this->assertFalse($invoicePolicy->view($deniedUser, $invoice));
            $this->assertFalse($invoicePolicy->refreshPaymentStatus($deniedUser, $invoice));
            $this->assertFalse($detailPolicy->viewAny($deniedUser));
            $this->assertFalse($detailPolicy->view($deniedUser, $detail));
        }
    }

    public function test_guest_customer_and_unassigned_user_cannot_access_admin_invoices(): void
    {
        $adminDomain = (string) config('app.admin_domain');
        $invoice = Invoice::factory()->create();

        $this->get("http://{$adminDomain}/invoices")
            ->assertRedirect("http://{$adminDomain}/login");
        $this->get("http://{$adminDomain}/invoices/{$invoice->id}")
            ->assertRedirect("http://{$adminDomain}/login");

        $verifiedCustomer = User::factory()->customer()->create();
        $this->actingAs($verifiedCustomer);
        $this->assertFalse(InvoiceResource::canAccess());
        $this->get("http://{$adminDomain}/invoices")->assertForbidden();
        $this->get("http://{$adminDomain}/invoices/{$invoice->id}")->assertForbidden();
        Livewire::test(ListInvoices::class)->assertForbidden();
        Livewire::test(ViewInvoice::class, ['record' => $invoice->id])->assertForbidden();

        $unassignedUser = User::factory()->create();
        $this->actingAs($unassignedUser);
        $this->assertFalse(InvoiceResource::canAccess());
        $this->get("http://{$adminDomain}/invoices")->assertForbidden();
        $this->get("http://{$adminDomain}/invoices/{$invoice->id}")->assertForbidden();
    }

    #[DataProvider('backofficeRoleProvider')]
    public function test_backoffice_roles_can_list_click_and_view_invoices_with_detail_and_peserta_tabs(string $roleState): void
    {
        $adminDomain = (string) config('app.admin_domain');
        $backofficeUser = $this->createUserForRole($roleState);
        $customerUser = User::factory()->customer()->create();
        $tour = Tour::factory()->create(['name' => 'Explore Tokyo Autumn 5H4M', 'code' => 'RNS-JP-001']);
        $variant = TourVariant::factory()->create(['tour_id' => $tour->id, 'code' => 'RNS-JP-001-NOV']);

        $invoice = Invoice::factory()->create([
            'no_form' => 'RNS-20261222-ADM001',
            'user_id' => $customerUser->id,
            'tour_id' => $tour->id,
            'tour_variant_id' => $variant->id,
            'booker_name' => 'Rina Kartika',
            'booker_email' => 'rina@example.com',
            'booker_phone' => '081234567890',
            'total_adult' => 1,
            'total_child' => 1,
            'price_adult' => 12000000,
            'price_child' => 9000000,
            'subtotal_amount' => 21000000,
            'total_amount' => 21000000,
            'outstanding_amount' => 21000000,
            'payment_amount' => 0,
            'status' => InvoiceStatus::Pending,
        ]);

        Bill::factory()->create([
            'invoice_id' => $invoice->id,
            'bill_amount' => 21000000,
            'status' => BillStatus::Pending,
            'payment_method' => 'bca_va',
            'midtrans_order_id' => 'RNS-20261222-ADM001-01',
            'midtrans_transaction_id' => 'mt-txn-admin-001',
            'midtrans_transaction_status' => MidtransTransactionStatus::Pending,
        ]);

        $adultParticipant = InvoiceDetail::factory()->create([
            'invoice_id' => $invoice->id,
            'passenger_type' => PassengerType::Adult,
            'passenger_name' => 'Rina Kartika',
            'passenger_info' => [
                'email' => 'rina@example.com',
                'phone' => '081234567890',
                'gender' => Gender::Female->value,
                'birth_date' => '1990-04-12',
            ],
        ]);
        $childParticipant = InvoiceDetail::factory()->create([
            'invoice_id' => $invoice->id,
            'passenger_type' => PassengerType::Child,
            'passenger_name' => 'Bima Kartika',
            'passenger_info' => [
                'email' => null,
                'phone' => null,
                'gender' => Gender::Male->value,
                'birth_date' => '2018-07-03',
            ],
        ]);

        $this->actingAs($backofficeUser);

        $this->assertSame(NavigationGroup::Transactions, InvoiceResource::getNavigationGroup());
        $this->assertSame('Transaksi', NavigationGroup::Transactions->getLabel());
        $this->assertSame('Invoice', InvoiceResource::getNavigationLabel());
        $this->assertFalse(InvoiceResource::canCreate());
        $this->assertFalse(InvoiceResource::canEdit($invoice));
        $this->assertFalse(InvoiceResource::canDelete($invoice));

        $indexResponse = $this->get("http://{$adminDomain}/invoices");
        $indexResponse->assertOk()
            ->assertSee('Transaksi', false)
            ->assertSee('Invoice', false)
            ->assertSeeLivewire(ListInvoices::class);

        $listComponent = Livewire::test(ListInvoices::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$invoice])
            ->searchTable('RNS-20261222-ADM001')
            ->assertCanSeeTableRecords([$invoice]);

        $this->assertSame('Action', $listComponent->instance()->getTable()->getRecordActionsColumnLabel());
        $this->assertSame(RecordActionsPosition::AfterColumns, $listComponent->instance()->getTable()->getRecordActionsPosition());

        $viewUrl = InvoiceResource::getUrl('view', ['record' => $invoice]);
        $this->assertSame("http://{$adminDomain}/invoices/{$invoice->id}", $viewUrl);

        $viewResponse = $this->get($viewUrl);
        $viewResponse->assertOk()
            ->assertSeeLivewire(ViewInvoice::class)
            ->assertSee('RNS-20261222-ADM001', false)
            ->assertSee('mt-txn-admin-001', false)
            ->assertSee('RNS-20261222-ADM001-01', false)
            ->assertSee('Menunggu Pembayaran', false)
            ->assertSee('Refresh', false)
            ->assertSee('Detail', false)
            ->assertSee('Peserta', false);

        Livewire::test(ViewInvoice::class, ['record' => $invoice->id])
            ->assertOk()
            ->assertActionExists(TestAction::make('refreshMidtransStatus')->schemaComponent('status'))
            ->assertActionVisible(TestAction::make('refreshMidtransStatus')->schemaComponent('status'));

        Livewire::test(DetailsRelationManager::class, [
            'ownerRecord' => $invoice,
            'pageClass' => ViewInvoice::class,
        ])
            ->assertOk()
            ->assertCanSeeTableRecords([$adultParticipant, $childParticipant])
            ->assertSee('Rina Kartika')
            ->assertSee('Bima Kartika')
            ->assertSee('Dewasa')
            ->assertSee('Anak')
            ->assertSee('Perempuan')
            ->assertSee('Laki-laki')
            ->filterTable('passenger_type', PassengerType::Child->value)
            ->assertCanSeeTableRecords([$childParticipant])
            ->assertCanNotSeeTableRecords([$adultParticipant]);
    }

    public function test_admin_can_refresh_payment_status_from_midtrans_and_reconcile_invoice_and_bill(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'https://api.sandbox.midtrans.com/v2/RNS-20261222-SYNC01-01/status' => Http::response([
                'status_code' => '200',
                'order_id' => 'RNS-20261222-SYNC01-01',
                'transaction_id' => '57d5293c-e65f-4a29-95e4-5959c3fa396b',
                'gross_amount' => '17800000.00',
                'payment_type' => 'bank_transfer',
                'transaction_status' => 'settlement',
                'fraud_status' => 'accept',
                'transaction_time' => '2026-12-22 10:00:00',
                'settlement_time' => '2026-12-22 10:05:30',
                'va_numbers' => [
                    ['bank' => 'bca', 'va_number' => '12345678901'],
                ],
            ], 200),
        ]);

        $adminUser = User::factory()->admin()->create();
        $invoice = Invoice::factory()->create([
            'no_form' => 'RNS-20261222-SYNC01',
            'total_amount' => 17800000,
            'subtotal_amount' => 17800000,
            'outstanding_amount' => 17800000,
            'payment_amount' => 0,
            'status' => InvoiceStatus::Pending,
        ]);
        $bill = Bill::factory()->create([
            'invoice_id' => $invoice->id,
            'bill_amount' => 17800000,
            'status' => BillStatus::Pending,
            'payment_method' => null,
            'midtrans_order_id' => 'RNS-20261222-SYNC01-01',
            'midtrans_transaction_id' => null,
            'midtrans_transaction_status' => null,
        ]);

        $this->actingAs($adminUser);

        Livewire::test(ViewInvoice::class, ['record' => $invoice->id])
            ->assertOk()
            ->assertSee('Menunggu Pembayaran')
            ->callAction(TestAction::make('refreshMidtransStatus')->schemaComponent('status'))
            ->assertNotified('Status Pembayaran Diperbarui')
            ->assertSee('Lunas')
            ->assertSee('57d5293c-e65f-4a29-95e4-5959c3fa396b')
            ->assertSee('BCA Virtual Account');

        Http::assertSent(static function (HttpClientRequest $request): bool {
            return $request->method() === 'GET'
                && $request->url() === 'https://api.sandbox.midtrans.com/v2/RNS-20261222-SYNC01-01/status';
        });

        $invoice->refresh();
        $bill->refresh();

        $this->assertSame(InvoiceStatus::Paid, $invoice->status);
        $this->assertSame('17800000.00', (string) $invoice->payment_amount);
        $this->assertSame('0.00', (string) $invoice->outstanding_amount);
        $this->assertSame($adminUser->id, $invoice->update_by);

        $this->assertSame(BillStatus::Paid, $bill->status);
        $this->assertSame('57d5293c-e65f-4a29-95e4-5959c3fa396b', $bill->midtrans_transaction_id);
        $this->assertSame(MidtransTransactionStatus::Settlement, $bill->midtrans_transaction_status);
        $this->assertSame('bank_transfer', $bill->payment_method);
        $this->assertNotNull($bill->payment_date);
        $this->assertSame($adminUser->id, $bill->update_by);
    }

    public function test_admin_refresh_handles_unselected_midtrans_payment_missing_bill_and_api_errors_gracefully(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'https://api.sandbox.midtrans.com/v2/RNS-20261222-404001-01/status' => Http::response([
                'status_code' => '404',
                'status_message' => "Transaction doesn't exist.",
            ], 404),
            'https://api.sandbox.midtrans.com/v2/RNS-20261222-ERR001-01/status' => Http::response([
                'status_code' => '500',
                'status_message' => 'Internal server error',
            ], 500),
        ]);

        $adminUser = User::factory()->admin()->create();
        $this->actingAs($adminUser);

        // 1. Midtrans returns 404 (customer hasn't chosen payment method in Snap yet).
        $notYetChosenInvoice = Invoice::factory()->create([
            'no_form' => 'RNS-20261222-404001',
            'status' => InvoiceStatus::Pending,
        ]);
        Bill::factory()->create([
            'invoice_id' => $notYetChosenInvoice->id,
            'bill_amount' => $notYetChosenInvoice->total_amount,
            'status' => BillStatus::Pending,
            'midtrans_order_id' => 'RNS-20261222-404001-01',
        ]);

        Livewire::test(ViewInvoice::class, ['record' => $notYetChosenInvoice->id])
            ->callAction(TestAction::make('refreshMidtransStatus')->schemaComponent('status'))
            ->assertNotified('Status Pembayaran Dicek');

        $this->assertSame(InvoiceStatus::Pending, $notYetChosenInvoice->fresh()->status);

        // 2. Invoice without a bill / midtrans_order_id.
        $noBillInvoice = Invoice::factory()->create([
            'no_form' => 'RNS-20261222-NOBILL',
            'status' => InvoiceStatus::Pending,
        ]);

        Livewire::test(ViewInvoice::class, ['record' => $noBillInvoice->id])
            ->callAction(TestAction::make('refreshMidtransStatus')->schemaComponent('status'))
            ->assertNotified('Status Pembayaran Dicek');

        // 3. Midtrans API failure surfaces a danger notification without crashing.
        $apiErrorInvoice = Invoice::factory()->create([
            'no_form' => 'RNS-20261222-ERR001',
            'status' => InvoiceStatus::Pending,
        ]);
        Bill::factory()->create([
            'invoice_id' => $apiErrorInvoice->id,
            'bill_amount' => $apiErrorInvoice->total_amount,
            'status' => BillStatus::Pending,
            'midtrans_order_id' => 'RNS-20261222-ERR001-01',
        ]);

        Livewire::test(ViewInvoice::class, ['record' => $apiErrorInvoice->id])
            ->callAction(TestAction::make('refreshMidtransStatus')->schemaComponent('status'))
            ->assertNotified('Gagal Mengecek Pembayaran Midtrans');

        $this->assertSame(InvoiceStatus::Pending, $apiErrorInvoice->fresh()->status);
    }

    public function test_admin_invoice_view_escapes_user_provided_booker_and_participant_fields(): void
    {
        $adminDomain = (string) config('app.admin_domain');
        $adminUser = User::factory()->admin()->create();
        $xssPayload = '<script>alert("xss")</script>';

        $invoice = Invoice::factory()->create([
            'booker_name' => "Rina {$xssPayload}",
            'note' => "Catatan {$xssPayload}",
        ]);
        InvoiceDetail::factory()->create([
            'invoice_id' => $invoice->id,
            'passenger_name' => "Peserta {$xssPayload}",
        ]);

        $this->actingAs($adminUser);

        $response = $this->get("http://{$adminDomain}/invoices/{$invoice->id}");
        $response->assertOk();
        $response->assertDontSee($xssPayload, false);

        Livewire::test(DetailsRelationManager::class, [
            'ownerRecord' => $invoice,
            'pageClass' => ViewInvoice::class,
        ])
            ->assertOk()
            ->assertDontSeeHtml($xssPayload);
    }

    private function createUserForRole(string $roleState): User
    {
        return match ($roleState) {
            'super_admin' => User::factory()->superAdmin()->create(),
            'admin' => User::factory()->admin()->create(),
            'employee' => User::factory()->employee()->create(),
            default => User::factory()->create(),
        };
    }
}
