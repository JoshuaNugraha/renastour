<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\BillStatus;
use App\Enums\Gender;
use App\Enums\InvoiceStatus;
use App\Enums\PassengerType;
use App\Filament\Customer\Resources\Transactions\Pages\ListTransactions;
use App\Filament\Customer\Resources\Transactions\Pages\ViewTransaction;
use App\Filament\Customer\Resources\Transactions\RelationManagers\DetailsRelationManager;
use App\Filament\Customer\Resources\Transactions\TransactionResource;
use App\Models\Bill;
use App\Models\Invoice;
use App\Models\InvoiceDetail;
use App\Models\Tour;
use App\Models\TourVariant;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Tables\Enums\RecordActionsPosition;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CustomerTransactionResourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('customer');
    }

    public function test_guest_unverified_customer_and_backoffice_users_cannot_access_customer_transactions(): void
    {
        $portalDomain = (string) config('app.portal_domain');
        $ownerCustomer = User::factory()->customer()->create();
        $invoice = Invoice::factory()->create(['user_id' => $ownerCustomer->id]);

        $this->get("http://{$portalDomain}/transactions")
            ->assertRedirect("http://{$portalDomain}/login");
        $this->get("http://{$portalDomain}/transactions/{$invoice->id}")
            ->assertRedirect("http://{$portalDomain}/login");

        $unverifiedCustomer = User::factory()->customer()->unverified()->create();
        $this->actingAs($unverifiedCustomer);
        $this->assertFalse(TransactionResource::canAccess());
        $this->get("http://{$portalDomain}/transactions")->assertForbidden();
        $this->get("http://{$portalDomain}/transactions/{$invoice->id}")->assertForbidden();

        $adminUser = User::factory()->admin()->create();
        $this->actingAs($adminUser);
        $this->assertFalse(TransactionResource::canAccess());
        $this->get("http://{$portalDomain}/transactions")->assertForbidden();
        $this->get("http://{$portalDomain}/transactions/{$invoice->id}")->assertForbidden();
        Livewire::test(ListTransactions::class)->assertForbidden();
    }

    public function test_verified_customer_sees_standalone_transaksi_menu_own_list_and_detail_plus_peserta_tabs(): void
    {
        $portalDomain = (string) config('app.portal_domain');
        $mainDomain = (string) config('app.domain');
        $ownerCustomer = User::factory()->customer()->create();
        $otherCustomer = User::factory()->customer()->create();

        $tour = Tour::factory()->create(['name' => 'Bali Cultural Escape 4H3M', 'code' => 'RNS-BL-001']);
        $variant = TourVariant::factory()->create(['tour_id' => $tour->id, 'code' => 'RNS-BL-001-DEC']);

        $ownPendingInvoice = Invoice::factory()->create([
            'no_form' => 'RNS-20261222-CUST01',
            'user_id' => $ownerCustomer->id,
            'tour_id' => $tour->id,
            'tour_variant_id' => $variant->id,
            'booker_name' => 'Siti Rahma',
            'booker_email' => 'siti@example.com',
            'booker_phone' => '081355566677',
            'total_adult' => 1,
            'total_child' => 1,
            'price_adult' => 5500000,
            'price_child' => 4200000,
            'subtotal_amount' => 9700000,
            'total_amount' => 9700000,
            'outstanding_amount' => 9700000,
            'payment_amount' => 0,
            'status' => InvoiceStatus::Pending,
        ]);
        Bill::factory()->create([
            'invoice_id' => $ownPendingInvoice->id,
            'bill_amount' => 9700000,
            'status' => BillStatus::Pending,
            'payment_method' => 'qris',
            'midtrans_order_id' => 'RNS-20261222-CUST01-01',
        ]);

        $adultParticipant = InvoiceDetail::factory()->create([
            'invoice_id' => $ownPendingInvoice->id,
            'passenger_type' => PassengerType::Adult,
            'passenger_name' => 'Siti Rahma',
            'passenger_info' => [
                'email' => 'siti@example.com',
                'phone' => '081355566677',
                'gender' => Gender::Female->value,
                'birth_date' => '1992-08-20',
            ],
        ]);
        $childParticipant = InvoiceDetail::factory()->create([
            'invoice_id' => $ownPendingInvoice->id,
            'passenger_type' => PassengerType::Child,
            'passenger_name' => 'Rafa Rahma',
            'passenger_info' => [
                'email' => null,
                'phone' => null,
                'gender' => Gender::Male->value,
                'birth_date' => '2019-02-11',
            ],
        ]);

        $otherCustomerInvoice = Invoice::factory()->create([
            'no_form' => 'RNS-20261222-OTHER1',
            'user_id' => $otherCustomer->id,
        ]);

        $this->actingAs($ownerCustomer);

        // Standalone menu without parent group
        $this->assertNull(TransactionResource::getNavigationGroup());
        $this->assertSame('Transaksi', TransactionResource::getNavigationLabel());
        $this->assertFalse(TransactionResource::canCreate());
        $this->assertFalse(TransactionResource::canEdit($ownPendingInvoice));
        $this->assertFalse(TransactionResource::canDelete($ownPendingInvoice));

        $indexResponse = $this->get("http://{$portalDomain}/transactions");
        $indexResponse->assertOk()
            ->assertSee('Transaksi', false)
            ->assertSeeLivewire(ListTransactions::class)
            ->assertSee('RNS-20261222-CUST01', false)
            ->assertDontSee('RNS-20261222-OTHER1', false);

        $listComponent = Livewire::test(ListTransactions::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$ownPendingInvoice])
            ->assertCanNotSeeTableRecords([$otherCustomerInvoice]);

        $this->assertSame('Action', $listComponent->instance()->getTable()->getRecordActionsColumnLabel());
        $this->assertSame(RecordActionsPosition::AfterColumns, $listComponent->instance()->getTable()->getRecordActionsPosition());

        // View own transaction with Detail & Peserta tabs
        $viewResponse = $this->get("http://{$portalDomain}/transactions/{$ownPendingInvoice->id}");
        $viewResponse->assertOk()
            ->assertSeeLivewire(ViewTransaction::class)
            ->assertSee('RNS-20261222-CUST01', false)
            ->assertSee('RNS-20261222-CUST01-01', false)
            ->assertSee('Menunggu Pembayaran', false)
            ->assertSee('QRIS', false)
            ->assertSee('Bali Cultural Escape 4H3M', false)
            ->assertSee('Detail', false)
            ->assertSee('Peserta', false)
            ->assertSee("http://{$mainDomain}/make-payment/RNS-20261222-CUST01", false)
            ->assertDontSee('Midtrans', false);

        Livewire::test(DetailsRelationManager::class, [
            'ownerRecord' => $ownPendingInvoice,
            'pageClass' => ViewTransaction::class,
        ])
            ->assertOk()
            ->assertCanSeeTableRecords([$adultParticipant, $childParticipant])
            ->assertSee('Siti Rahma')
            ->assertSee('Rafa Rahma')
            ->assertSee('Dewasa')
            ->assertSee('Anak')
            ->filterTable('passenger_type', PassengerType::Adult->value)
            ->assertCanSeeTableRecords([$adultParticipant])
            ->assertCanNotSeeTableRecords([$childParticipant]);
    }

    public function test_customer_cannot_view_another_customers_transaction_and_receives_not_found(): void
    {
        $portalDomain = (string) config('app.portal_domain');
        $ownerCustomer = User::factory()->customer()->create();
        $otherCustomer = User::factory()->customer()->create();

        $otherInvoice = Invoice::factory()->create([
            'no_form' => 'RNS-20261222-PRIV01',
            'user_id' => $otherCustomer->id,
        ]);

        $this->actingAs($ownerCustomer);

        $this->get("http://{$portalDomain}/transactions/{$otherInvoice->id}")
            ->assertNotFound();
    }

    public function test_customer_transaction_view_hides_continue_payment_action_when_paid(): void
    {
        $portalDomain = (string) config('app.portal_domain');
        $customerUser = User::factory()->customer()->create();

        $paidInvoice = Invoice::factory()->paid()->create([
            'no_form' => 'RNS-20261222-PAID99',
            'user_id' => $customerUser->id,
        ]);
        Bill::factory()->paid()->create([
            'invoice_id' => $paidInvoice->id,
            'bill_amount' => $paidInvoice->total_amount,
            'midtrans_order_id' => 'RNS-20261222-PAID99-01',
        ]);

        $this->actingAs($customerUser);

        $this->get("http://{$portalDomain}/transactions/{$paidInvoice->id}")
            ->assertOk()
            ->assertSee('Lunas', false)
            ->assertDontSee('Lanjutkan Pembayaran', false);
    }

    public function test_customer_transaction_view_escapes_user_provided_content(): void
    {
        $portalDomain = (string) config('app.portal_domain');
        $customerUser = User::factory()->customer()->create();
        $xssPayload = '<script>alert("customer-xss")</script>';

        $invoice = Invoice::factory()->create([
            'user_id' => $customerUser->id,
            'booker_name' => "Pemesan {$xssPayload}",
            'note' => "Catatan {$xssPayload}",
        ]);
        InvoiceDetail::factory()->create([
            'invoice_id' => $invoice->id,
            'passenger_name' => "Peserta {$xssPayload}",
        ]);

        $this->actingAs($customerUser);

        $this->get("http://{$portalDomain}/transactions/{$invoice->id}")
            ->assertOk()
            ->assertDontSee($xssPayload, false);

        Livewire::test(DetailsRelationManager::class, [
            'ownerRecord' => $invoice,
            'pageClass' => ViewTransaction::class,
        ])
            ->assertOk()
            ->assertDontSeeHtml($xssPayload);
    }
}
