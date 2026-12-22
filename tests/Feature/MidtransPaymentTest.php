<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\BillStatus;
use App\Enums\Gender;
use App\Enums\InvoiceStatus;
use App\Enums\PassengerType;
use App\Models\Bill;
use App\Models\Invoice;
use App\Models\Tour;
use App\Models\TourVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class MidtransPaymentTest extends TestCase
{
    use RefreshDatabase;

    private const string TEST_CLIENT_KEY = 'SB-Mid-client-test-key-123';

    private const string TEST_SERVER_KEY = 'SB-Mid-server-test-key-456';

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('midtrans.client_key', self::TEST_CLIENT_KEY);
        config()->set('midtrans.server_key', self::TEST_SERVER_KEY);
        config()->set('midtrans.signature_secret_key', '');
        config()->set('midtrans.is_production', false);
        config()->set('midtrans.is_3ds', true);
        config()->set('midtrans.snap_url', null);
        config()->set('midtrans.snap_js_url', null);
        config()->set('midtrans.api_base_url', null);
    }

    public function test_payment_page_shows_buat_pesanan_button_without_snap_script_or_payment_method_selection(): void
    {
        $mainDomain = (string) config('app.domain');
        $customerUser = User::factory()->customer()->create();

        $response = $this->actingAs($customerUser)->get("http://{$mainDomain}/payment");

        $response->assertOk();
        $response->assertSee('Buat Pesanan', false);
        $response->assertDontSee('name="v5-pay"', false);
        $response->assertDontSee('pay-method-grid', false);
        $response->assertDontSee('snap/snap.js', false);
        $response->assertDontSee('id="v5-payment-unavailable"', false);
        $response->assertDontSee('Midtrans', false);
    }

    public function test_make_payment_page_uses_production_snap_script_when_production_mode_is_enabled(): void
    {
        config()->set('midtrans.is_production', true);

        $mainDomain = (string) config('app.domain');
        $customerUser = User::factory()->customer()->create();
        $invoice = Invoice::factory()->create([
            'user_id' => $customerUser->id,
            'no_form' => 'RNS-20261222-PROD01',
            'status' => InvoiceStatus::Pending,
        ]);
        Bill::factory()->create([
            'invoice_id' => $invoice->id,
            'status' => BillStatus::Pending,
            'midtrans_order_id' => 'RNS-20261222-PROD01-01',
        ]);

        $response = $this->actingAs($customerUser)->get("http://{$mainDomain}/make-payment/{$invoice->no_form}");

        $response->assertOk();
        $response->assertSee('https://app.midtrans.com/snap/snap.js', false);
        $response->assertDontSee('https://app.sandbox.midtrans.com/snap/snap.js', false);
    }

    public function test_payment_page_shows_unconfigured_notice_when_keys_are_missing(): void
    {
        config()->set('midtrans.client_key', '');
        config()->set('midtrans.server_key', '');

        $mainDomain = (string) config('app.domain');
        $customerUser = User::factory()->customer()->create();

        $response = $this->actingAs($customerUser)->get("http://{$mainDomain}/payment");

        $response->assertOk();
        $response->assertSee('id="v5-payment-unavailable"', false);
        $response->assertDontSee('Midtrans', false);
        $response->assertDontSee('MIDTRANS_', false);
        $response->assertDontSee('snap/snap.js', false);
    }

    public function test_make_payment_page_security_blocks_guests_non_customers_missing_invoices_and_other_customers(): void
    {
        $mainDomain = (string) config('app.domain');
        $portalDomain = (string) config('app.portal_domain');
        $ownerCustomer = User::factory()->customer()->create();
        $otherCustomer = User::factory()->customer()->create();
        $unverifiedCustomer = User::factory()->customer()->unverified()->create();
        $adminUser = User::factory()->admin()->create();

        $invoiceWithBill = Invoice::factory()->create([
            'user_id' => $ownerCustomer->id,
            'no_form' => 'RNS-20261222-SEC001',
        ]);
        Bill::factory()->create([
            'invoice_id' => $invoiceWithBill->id,
            'midtrans_order_id' => 'RNS-20261222-SEC001-01',
        ]);

        $invoiceWithoutBill = Invoice::factory()->create([
            'user_id' => $ownerCustomer->id,
            'no_form' => 'RNS-20261222-NOBILL',
        ]);

        // Guest redirected to portal login
        $this->get("http://{$mainDomain}/make-payment/{$invoiceWithBill->no_form}")
            ->assertRedirect("http://{$portalDomain}/login?redirect=payment");

        // Non-verified customer & admin get 403
        $this->actingAs($unverifiedCustomer)
            ->get("http://{$mainDomain}/make-payment/{$invoiceWithBill->no_form}")
            ->assertForbidden();

        $this->actingAs($adminUser)
            ->get("http://{$mainDomain}/make-payment/{$invoiceWithBill->no_form}")
            ->assertForbidden();

        // Missing invoice & invoice without bill return 404
        $this->actingAs($ownerCustomer)
            ->get("http://{$mainDomain}/make-payment/RNS-NON-EXISTENT")
            ->assertNotFound();

        $this->actingAs($ownerCustomer)
            ->get("http://{$mainDomain}/make-payment/{$invoiceWithoutBill->no_form}")
            ->assertNotFound();

        // Cross-customer access returns 404 (never reveals another customer's invoice)
        $this->actingAs($otherCustomer)
            ->get("http://{$mainDomain}/make-payment/{$invoiceWithBill->no_form}")
            ->assertNotFound();
    }

    public function test_make_payment_page_renders_loading_screen_and_snap_for_pending_invoice_and_success_when_paid(): void
    {
        $mainDomain = (string) config('app.domain');
        $customerUser = User::factory()->customer()->create();

        $pendingInvoice = Invoice::factory()->create([
            'user_id' => $customerUser->id,
            'no_form' => 'RNS-20261222-PEND01',
            'status' => InvoiceStatus::Pending,
        ]);
        Bill::factory()->create([
            'invoice_id' => $pendingInvoice->id,
            'status' => BillStatus::Pending,
            'midtrans_order_id' => 'RNS-20261222-PEND01-01',
            'midtrans_snap_token' => 'snap-token-pending-01',
        ]);

        $pendingResponse = $this->actingAs($customerUser)
            ->get("http://{$mainDomain}/make-payment/{$pendingInvoice->no_form}");

        $pendingResponse->assertOk();
        $pendingResponse->assertSee('https://app.sandbox.midtrans.com/snap/snap.js', false);
        $pendingResponse->assertSee('data-client-key="'.self::TEST_CLIENT_KEY.'"', false);
        $pendingResponse->assertSee('id="v5-mp-loading" class="mp-loading-screen" aria-live="polite" >', false);
        $pendingResponse->assertSee('id="v5-mp-result" class="section mp-result-section"  hidden', false);
        $pendingResponse->assertSee('id="v5-snap-backdrop"', false);
        $pendingResponse->assertSee('id="v5-mp-check-btn"', false);
        $pendingResponse->assertSee('Cek Pembayaran', false);
        $pendingResponse->assertSee('id="v5-mp-va-box"', false);
        $pendingResponse->assertDontSee('Midtrans', false);

        $paidInvoice = Invoice::factory()->paid()->create([
            'user_id' => $customerUser->id,
            'no_form' => 'RNS-20261222-PAID01',
        ]);
        Bill::factory()->paid()->create([
            'invoice_id' => $paidInvoice->id,
            'midtrans_order_id' => 'RNS-20261222-PAID01-01',
        ]);

        $paidResponse = $this->actingAs($customerUser)
            ->get("http://{$mainDomain}/make-payment/{$paidInvoice->no_form}");

        $paidResponse->assertOk();
        $paidResponse->assertSee('id="v5-mp-loading" class="mp-loading-screen" aria-live="polite"  hidden', false);
        $paidResponse->assertSee('Pembayaran Berhasil', false);
    }

    public function test_verified_customer_can_create_midtrans_snap_checkout_transaction_with_server_side_pricing(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'token' => 'snap-token-abc-123',
                'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v4/redirection/snap-token-abc-123',
            ], 201),
        ]);

        $mainDomain = (string) config('app.domain');
        $customerUser = User::factory()->customer()->create();
        $tour = Tour::factory()->create([
            'name' => 'Singapore Iconic Discovery 4H3M',
            'code' => 'RNS-SG-001',
            'price_adult' => 9999999,
            'price_child' => 8888888,
        ]);
        $tourVariant = TourVariant::factory()->create([
            'tour_id' => $tour->id,
            'code' => 'RNS-SG-001-DEC',
            'price_adult' => 8900000,
            'price_child' => 7200000,
            'quota' => 10,
        ]);

        $payload = $this->validCheckoutPayload($tour, $tourVariant);

        $response = $this->actingAs($customerUser)
            ->postJson("http://{$mainDomain}/payment", $payload);

        $response->assertCreated();
        $response->assertJsonPath('data.snap_token', 'snap-token-abc-123');
        $response->assertJsonPath('data.redirect_url', 'https://app.sandbox.midtrans.com/snap/v4/redirection/snap-token-abc-123');
        $response->assertJsonPath('data.gross_amount', 25000000);
        $response->assertJsonPath('data.status', BillStatus::Pending->value);

        $invoice = Invoice::query()->with(['details', 'bills'])->first();
        $this->assertNotNull($invoice);
        $response->assertJsonPath('data.make_payment_url', "http://{$mainDomain}/make-payment/{$invoice->no_form}");
        $this->assertSame($customerUser->id, $invoice->user_id);
        $this->assertSame($customerUser->id, $invoice->create_by);
        $this->assertSame($tour->id, $invoice->tour_id);
        $this->assertSame($tourVariant->id, $invoice->tour_variant_id);
        $this->assertSame('Rina Kartika', $invoice->booker_name);
        $this->assertSame('rina@example.com', $invoice->booker_email);
        $this->assertSame('081234567890', $invoice->booker_phone);
        $this->assertSame(InvoiceStatus::Pending, $invoice->status);
        $this->assertSame('25000000.00', (string) $invoice->total_amount);
        $this->assertSame('25000000.00', (string) $invoice->outstanding_amount);
        $this->assertSame('0.00', (string) $invoice->payment_amount);
        $this->assertCount(3, $invoice->details);

        $bill = $invoice->bills->first();
        $this->assertNotNull($bill);
        $this->assertSame(BillStatus::Pending, $bill->status);
        $this->assertNull($bill->payment_method);
        $this->assertSame('25000000.00', (string) $bill->bill_amount);
        $this->assertSame('snap-token-abc-123', $bill->midtrans_snap_token);
        $this->assertSame($customerUser->id, $bill->create_by);

        $expectedAuthHeader = 'Basic '.base64_encode(self::TEST_SERVER_KEY.':');

        Http::assertSent(static function (HttpClientRequest $request) use ($expectedAuthHeader, $bill, $invoice, $mainDomain): bool {
            $body = $request->data();
            $itemSum = array_reduce(
                $body['item_details'] ?? [],
                static fn (int $carry, array $item): int => $carry + ((int) $item['price'] * (int) $item['quantity']),
                0,
            );

            return $request->url() === 'https://app.sandbox.midtrans.com/snap/v1/transactions'
                && $request->hasHeader('Authorization', $expectedAuthHeader)
                && ($body['transaction_details']['order_id'] ?? null) === $bill->midtrans_order_id
                && ($body['transaction_details']['gross_amount'] ?? null) === 25000000
                && $itemSum === 25000000
                && ! array_key_exists('enabled_payments', $body)
                && ($body['credit_card']['secure'] ?? null) === true
                && ($body['callbacks']['finish'] ?? null) === "http://{$mainDomain}/make-payment/{$invoice->no_form}"
                && ($body['customer_details']['first_name'] ?? null) === 'Rina'
                && ($body['customer_details']['last_name'] ?? null) === 'Kartika'
                && ($body['customer_details']['email'] ?? null) === 'rina@example.com';
        });
    }

    public function test_checkout_supports_tour_without_variants_and_lets_midtrans_snap_display_all_methods(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'token' => 'snap-token-all-channel',
                'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v4/redirection/snap-token-all-channel',
            ], 201),
        ]);

        $mainDomain = (string) config('app.domain');
        $customerUser = User::factory()->customer()->create();
        $tour = Tour::factory()->create([
            'price_adult' => 6500000,
            'price_child' => 5000000,
        ]);

        $payload = $this->validCheckoutPayload($tour, null);

        $response = $this->actingAs($customerUser)
            ->postJson("http://{$mainDomain}/payment", $payload);

        $response->assertCreated();
        $response->assertJsonPath('data.gross_amount', 18000000);

        Http::assertSent(static function (HttpClientRequest $request): bool {
            $body = $request->data();

            return ! array_key_exists('enabled_payments', $body)
                && ($body['transaction_details']['gross_amount'] ?? null) === 18000000;
        });
    }

    #[DataProvider('unauthorizedCheckoutUserProvider')]
    public function test_unauthorized_users_cannot_create_checkout_transaction_or_check_payment_status(string $userType): void
    {
        Http::preventStrayRequests();

        $mainDomain = (string) config('app.domain');
        $tour = Tour::factory()->create();
        $bill = Bill::factory()->create();

        $payload = $this->validCheckoutPayload($tour, null);

        if ($userType === 'guest') {
            $storeResponse = $this->postJson("http://{$mainDomain}/payment", $payload);
            $showResponse = $this->getJson("http://{$mainDomain}/payment/status/{$bill->midtrans_order_id}");
        } else {
            $user = match ($userType) {
                'unverifiedCustomer' => User::factory()->customer()->unverified()->create(),
                'admin' => User::factory()->admin()->create(),
                default => User::factory()->create(),
            };

            $storeResponse = $this->actingAs($user)->postJson("http://{$mainDomain}/payment", $payload);
            $showResponse = $this->actingAs($user)->getJson("http://{$mainDomain}/payment/status/{$bill->midtrans_order_id}");
        }

        $storeResponse->assertForbidden();
        $showResponse->assertForbidden();
        $this->assertDatabaseCount('invoices', 1);
        Http::assertNothingSent();
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function unauthorizedCheckoutUserProvider(): array
    {
        return [
            'guest' => ['guest'],
            'unverified customer' => ['unverifiedCustomer'],
            'admin' => ['admin'],
        ];
    }

    public function test_checkout_rejects_mismatched_participant_counts_and_exceeded_variant_quota(): void
    {
        Http::preventStrayRequests();

        $mainDomain = (string) config('app.domain');
        $customerUser = User::factory()->customer()->create();
        $tour = Tour::factory()->create();
        $tourVariant = TourVariant::factory()->create([
            'tour_id' => $tour->id,
            'quota' => 2,
        ]);

        // Mismatched participant count
        $mismatchPayload = $this->validCheckoutPayload($tour, $tourVariant);
        $mismatchPayload['total_adult'] = 1;

        $this->actingAs($customerUser)
            ->postJson("http://{$mainDomain}/payment", $mismatchPayload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['participants']);

        // Exceeds variant quota (3 pax > quota 2)
        $quotaPayload = $this->validCheckoutPayload($tour, $tourVariant);

        $this->actingAs($customerUser)
            ->postJson("http://{$mainDomain}/payment", $quotaPayload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['total_adult']);

        // Missing tour_variant_id when tour has active variants
        $missingVariantPayload = $this->validCheckoutPayload($tour, null);
        $missingVariantPayload['total_child'] = 0;
        array_pop($missingVariantPayload['participants']);

        $this->actingAs($customerUser)
            ->postJson("http://{$mainDomain}/payment", $missingVariantPayload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['tour_variant_id']);

        Http::assertNothingSent();
    }

    public function test_checkout_returns_service_unavailable_when_midtrans_keys_are_not_configured(): void
    {
        Http::preventStrayRequests();
        config()->set('midtrans.client_key', '');
        config()->set('midtrans.server_key', '');

        $mainDomain = (string) config('app.domain');
        $customerUser = User::factory()->customer()->create();
        $tour = Tour::factory()->create();

        $response = $this->actingAs($customerUser)
            ->postJson("http://{$mainDomain}/payment", $this->validCheckoutPayload($tour, null));

        $response->assertStatus(503);
        $this->assertDatabaseCount('invoices', 0);
        $this->assertDatabaseCount('bills', 0);
        Http::assertNothingSent();
    }

    public function test_checkout_marks_invoice_and_bill_failed_when_midtrans_snap_api_errors(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'error_messages' => ['Access denied due to unauthorized transaction'],
            ], 401),
        ]);

        $mainDomain = (string) config('app.domain');
        $customerUser = User::factory()->customer()->create();
        $tour = Tour::factory()->create();

        $response = $this->actingAs($customerUser)
            ->postJson("http://{$mainDomain}/payment", $this->validCheckoutPayload($tour, null));

        $response->assertStatus(502);

        $invoice = Invoice::query()->first();
        $bill = Bill::query()->first();
        $this->assertNotNull($invoice);
        $this->assertNotNull($bill);
        $this->assertSame(InvoiceStatus::Failed, $invoice->status);
        $this->assertSame(BillStatus::Failed, $bill->status);
    }

    public function test_midtrans_notification_webhook_verifies_signature_and_marks_bill_and_invoice_paid(): void
    {
        $invoice = Invoice::factory()->create([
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
            'midtrans_order_id' => 'RNS-20261222-ABC123-01',
        ]);

        $notificationPayload = $this->signedNotificationPayload(
            orderId: 'RNS-20261222-ABC123-01',
            statusCode: '200',
            grossAmount: '17800000.00',
            transactionStatus: 'settlement',
            extra: [
                'transaction_id' => 'midtrans-trx-999',
                'payment_type' => 'bank_transfer',
                'settlement_time' => '2026-12-22 14:30:00',
                'va_numbers' => [
                    ['bank' => 'bca', 'va_number' => '12345678901'],
                ],
            ],
        );

        $response = $this->postJson('/api/midtrans/notification', $notificationPayload);

        $response->assertOk();
        $response->assertJson([
            'status' => 'ok',
            'order_id' => 'RNS-20261222-ABC123-01',
            'bill_status' => BillStatus::Paid->value,
            'invoice_status' => InvoiceStatus::Paid->value,
        ]);

        $bill->refresh();
        $invoice->refresh();

        $this->assertSame(BillStatus::Paid, $bill->status);
        $this->assertSame('bank_transfer', $bill->payment_method);
        $this->assertSame('midtrans-trx-999', $bill->payment_reference);
        $this->assertSame('midtrans-trx-999', $bill->midtrans_transaction_id);
        $this->assertNotNull($bill->payment_date);
        $this->assertIsArray($bill->midtrans_payload);
        $this->assertArrayNotHasKey('signature_key', $bill->midtrans_payload);

        $this->assertSame(InvoiceStatus::Paid, $invoice->status);
        $this->assertSame('17800000.00', (string) $invoice->payment_amount);
        $this->assertSame('0.00', (string) $invoice->outstanding_amount);
    }

    #[DataProvider('midtransNotificationStatusProvider')]
    public function test_midtrans_notification_maps_transaction_and_fraud_statuses_accurately(
        string $transactionStatus,
        ?string $fraudStatus,
        BillStatus $expectedBillStatus,
        InvoiceStatus $expectedInvoiceStatus,
    ): void {
        $invoice = Invoice::factory()->create([
            'total_amount' => 10000000,
            'subtotal_amount' => 10000000,
            'outstanding_amount' => 10000000,
            'payment_amount' => 0,
            'status' => InvoiceStatus::Pending,
        ]);
        $bill = Bill::factory()->create([
            'invoice_id' => $invoice->id,
            'bill_amount' => 10000000,
            'status' => BillStatus::Pending,
            'midtrans_order_id' => 'RNS-STATUS-TEST-01',
        ]);

        $payload = $this->signedNotificationPayload(
            orderId: 'RNS-STATUS-TEST-01',
            statusCode: '200',
            grossAmount: '10000000.00',
            transactionStatus: $transactionStatus,
            extra: $fraudStatus !== null ? ['fraud_status' => $fraudStatus] : [],
        );

        $this->postJson('/api/midtrans/notification', $payload)->assertOk();

        $bill->refresh();
        $invoice->refresh();

        $this->assertSame($expectedBillStatus, $bill->status);
        $this->assertSame($expectedInvoiceStatus, $invoice->status);
    }

    /**
     * @return array<string, array{0: string, 1: ?string, 2: BillStatus, 3: InvoiceStatus}>
     */
    public static function midtransNotificationStatusProvider(): array
    {
        return [
            'credit card capture accepted' => ['capture', 'accept', BillStatus::Paid, InvoiceStatus::Paid],
            'credit card capture challenge' => ['capture', 'challenge', BillStatus::Challenge, InvoiceStatus::Pending],
            'credit card capture denied' => ['capture', 'deny', BillStatus::Failed, InvoiceStatus::Failed],
            'expired transaction' => ['expire', null, BillStatus::Expired, InvoiceStatus::Expired],
            'cancelled transaction' => ['cancel', null, BillStatus::Cancelled, InvoiceStatus::Cancelled],
            'refunded transaction' => ['refund', null, BillStatus::Refunded, InvoiceStatus::Refunded],
        ];
    }

    public function test_midtrans_notification_rejects_invalid_signature_key_and_amount_mismatch(): void
    {
        $invoice = Invoice::factory()->create([
            'total_amount' => 15000000,
            'subtotal_amount' => 15000000,
            'outstanding_amount' => 15000000,
            'status' => InvoiceStatus::Pending,
        ]);
        $bill = Bill::factory()->create([
            'invoice_id' => $invoice->id,
            'bill_amount' => 15000000,
            'status' => BillStatus::Pending,
            'midtrans_order_id' => 'RNS-SEC-TEST-01',
        ]);

        $invalidSignaturePayload = $this->signedNotificationPayload(
            orderId: 'RNS-SEC-TEST-01',
            statusCode: '200',
            grossAmount: '15000000.00',
            transactionStatus: 'settlement',
        );
        $invalidSignaturePayload['signature_key'] = 'tampered-signature';

        $this->postJson('/api/midtrans/notification', $invalidSignaturePayload)->assertForbidden();

        $amountMismatchPayload = $this->signedNotificationPayload(
            orderId: 'RNS-SEC-TEST-01',
            statusCode: '200',
            grossAmount: '1000.00',
            transactionStatus: 'settlement',
        );

        $this->postJson('/api/midtrans/notification', $amountMismatchPayload)->assertUnprocessable();

        $bill->refresh();
        $invoice->refresh();
        $this->assertSame(BillStatus::Pending, $bill->status);
        $this->assertSame(InvoiceStatus::Pending, $invoice->status);
    }

    public function test_midtrans_notification_uses_dedicated_signature_secret_key_when_configured(): void
    {
        $dedicatedSignatureSecret = 'SB-Mid-sig-secret-dedicated-789';
        config()->set('midtrans.signature_secret_key', $dedicatedSignatureSecret);

        $invoice = Invoice::factory()->create([
            'total_amount' => 11000000,
            'subtotal_amount' => 11000000,
            'outstanding_amount' => 11000000,
            'payment_amount' => 0,
            'status' => InvoiceStatus::Pending,
        ]);
        $bill = Bill::factory()->create([
            'invoice_id' => $invoice->id,
            'bill_amount' => 11000000,
            'status' => BillStatus::Pending,
            'midtrans_order_id' => 'RNS-SIG-DEDICATED-01',
        ]);

        // Payload signed with server key instead of dedicated signature secret must be rejected.
        $signedWithServerKey = $this->signedNotificationPayload(
            orderId: 'RNS-SIG-DEDICATED-01',
            statusCode: '200',
            grossAmount: '11000000.00',
            transactionStatus: 'settlement',
        );
        $this->postJson('/api/midtrans/notification', $signedWithServerKey)->assertForbidden();

        // Payload signed with dedicated Signature Secret Key must succeed.
        $signedWithDedicatedSecret = [
            'order_id' => 'RNS-SIG-DEDICATED-01',
            'status_code' => '200',
            'gross_amount' => '11000000.00',
            'transaction_status' => 'settlement',
            'signature_key' => hash('sha512', 'RNS-SIG-DEDICATED-01'.'200'.'11000000.00'.$dedicatedSignatureSecret),
        ];
        $this->postJson('/api/midtrans/notification', $signedWithDedicatedSecret)->assertOk();

        $bill->refresh();
        $invoice->refresh();
        $this->assertSame(BillStatus::Paid, $bill->status);
        $this->assertSame(InvoiceStatus::Paid, $invoice->status);
    }

    public function test_midtrans_notification_is_idempotent_and_never_downgrades_a_paid_bill(): void
    {
        $invoice = Invoice::factory()->paid()->create([
            'total_amount' => 12000000,
            'subtotal_amount' => 12000000,
        ]);
        $bill = Bill::factory()->paid()->create([
            'invoice_id' => $invoice->id,
            'bill_amount' => 12000000,
            'midtrans_order_id' => 'RNS-IDEM-01',
        ]);

        $lateExpirePayload = $this->signedNotificationPayload(
            orderId: 'RNS-IDEM-01',
            statusCode: '202',
            grossAmount: '12000000.00',
            transactionStatus: 'expire',
        );

        $this->postJson('/api/midtrans/notification', $lateExpirePayload)->assertOk();

        $bill->refresh();
        $invoice->refresh();
        $this->assertSame(BillStatus::Paid, $bill->status);
        $this->assertSame(InvoiceStatus::Paid, $invoice->status);
        $this->assertSame('12000000.00', (string) $invoice->payment_amount);
    }

    public function test_customer_can_sync_own_order_status_and_cannot_inspect_another_customers_order(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'https://api.sandbox.midtrans.com/v2/RNS-SYNC-01/status' => Http::response([
                'status_code' => '200',
                'order_id' => 'RNS-SYNC-01',
                'transaction_id' => 'trx-sync-001',
                'transaction_status' => 'settlement',
                'fraud_status' => 'accept',
                'payment_type' => 'qris',
                'gross_amount' => '9500000.00',
                'settlement_time' => '2026-12-22 15:00:00',
            ], 200),
            'https://api.sandbox.midtrans.com/v2/RNS-NEW-02/status' => Http::response([
                'status_code' => '404',
                'status_message' => "Transaction doesn't exist.",
            ], 200),
        ]);

        $mainDomain = (string) config('app.domain');
        $ownerCustomer = User::factory()->customer()->create();
        $otherCustomer = User::factory()->customer()->create();

        $ownerInvoice = Invoice::factory()->create([
            'user_id' => $ownerCustomer->id,
            'total_amount' => 9500000,
            'subtotal_amount' => 9500000,
            'outstanding_amount' => 9500000,
            'status' => InvoiceStatus::Pending,
        ]);
        $ownerBill = Bill::factory()->create([
            'invoice_id' => $ownerInvoice->id,
            'bill_amount' => 9500000,
            'status' => BillStatus::Pending,
            'midtrans_order_id' => 'RNS-SYNC-01',
        ]);

        // Cross-customer access must return 404 without calling Midtrans
        $this->actingAs($otherCustomer)
            ->getJson("http://{$mainDomain}/payment/status/RNS-SYNC-01")
            ->assertNotFound();

        Http::assertNothingSent();

        // Owner syncs and reconciles paid state from Midtrans Status API
        $syncResponse = $this->actingAs($ownerCustomer)
            ->getJson("http://{$mainDomain}/payment/status/RNS-SYNC-01");

        $syncResponse->assertOk();
        $syncResponse->assertJsonPath('data.status', BillStatus::Paid->value);
        $syncResponse->assertJsonPath('data.invoice_status', InvoiceStatus::Paid->value);
        $syncResponse->assertJsonPath('data.is_paid', true);
        $syncResponse->assertJsonPath('data.synced', true);
        $syncResponse->assertJsonPath('data.snap_token', null);

        $ownerBill->refresh();
        $ownerInvoice->refresh();
        $this->assertSame(BillStatus::Paid, $ownerBill->status);
        $this->assertSame(InvoiceStatus::Paid, $ownerInvoice->status);

        // Unselected Snap popup (Midtrans returns status_code 404) keeps pending state cleanly
        $newInvoice = Invoice::factory()->create([
            'user_id' => $ownerCustomer->id,
            'total_amount' => 5000000,
            'subtotal_amount' => 5000000,
            'outstanding_amount' => 5000000,
            'status' => InvoiceStatus::Pending,
        ]);
        Bill::factory()->create([
            'invoice_id' => $newInvoice->id,
            'bill_amount' => 5000000,
            'status' => BillStatus::Pending,
            'midtrans_order_id' => 'RNS-NEW-02',
            'midtrans_snap_token' => 'snap-token-still-open',
        ]);

        $pendingResponse = $this->actingAs($ownerCustomer)
            ->getJson("http://{$mainDomain}/payment/status/RNS-NEW-02");

        $pendingResponse->assertOk();
        $pendingResponse->assertJsonPath('data.status', BillStatus::Pending->value);
        $pendingResponse->assertJsonPath('data.is_paid', false);
        $pendingResponse->assertJsonPath('data.synced', false);
        $pendingResponse->assertJsonPath('data.snap_token', 'snap-token-still-open');
    }

    public function test_status_endpoint_returns_virtual_account_and_mandiri_echannel_instructions_for_pending_bills(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'https://api.sandbox.midtrans.com/v2/RNS-VA-BCA-01/status' => Http::response([
                'status_code' => '201',
                'order_id' => 'RNS-VA-BCA-01',
                'transaction_id' => 'trx-va-bca-01',
                'transaction_status' => 'pending',
                'payment_type' => 'bank_transfer',
                'gross_amount' => '8900000.00',
                'va_numbers' => [
                    ['bank' => 'bca', 'va_number' => '8077700123456789'],
                ],
                'expiry_time' => '2026-12-23 14:30:00',
            ], 200),
            'https://api.sandbox.midtrans.com/v2/RNS-VA-MANDIRI-01/status' => Http::response([
                'status_code' => '201',
                'order_id' => 'RNS-VA-MANDIRI-01',
                'transaction_id' => 'trx-va-mandiri-01',
                'transaction_status' => 'pending',
                'payment_type' => 'echannel',
                'gross_amount' => '12500000.00',
                'biller_code' => '70012',
                'bill_key' => '990000000260',
                'expiry_time' => '2026-12-23 15:00:00',
            ], 200),
        ]);

        $mainDomain = (string) config('app.domain');
        $customerUser = User::factory()->customer()->create();

        $bcaInvoice = Invoice::factory()->create([
            'user_id' => $customerUser->id,
            'total_amount' => 8900000,
            'subtotal_amount' => 8900000,
            'outstanding_amount' => 8900000,
        ]);
        Bill::factory()->create([
            'invoice_id' => $bcaInvoice->id,
            'bill_amount' => 8900000,
            'status' => BillStatus::Pending,
            'midtrans_order_id' => 'RNS-VA-BCA-01',
        ]);

        $bcaResponse = $this->actingAs($customerUser)
            ->getJson("http://{$mainDomain}/payment/status/RNS-VA-BCA-01");

        $bcaResponse->assertOk();
        $bcaResponse->assertJsonPath('data.status', BillStatus::Pending->value);
        $bcaResponse->assertJsonPath('data.synced', true);
        $bcaResponse->assertJsonPath('data.payment_instruction.type', 'virtual_account');
        $bcaResponse->assertJsonPath('data.payment_instruction.method_label', 'BCA Virtual Account');
        $bcaResponse->assertJsonPath('data.payment_instruction.bank', 'BCA');
        $bcaResponse->assertJsonPath('data.payment_instruction.va_number', '8077700123456789');
        $bcaResponse->assertJsonPath('data.payment_instruction.expiry_time', '2026-12-23 14:30:00');

        $mandiriInvoice = Invoice::factory()->create([
            'user_id' => $customerUser->id,
            'total_amount' => 12500000,
            'subtotal_amount' => 12500000,
            'outstanding_amount' => 12500000,
        ]);
        Bill::factory()->create([
            'invoice_id' => $mandiriInvoice->id,
            'bill_amount' => 12500000,
            'status' => BillStatus::Pending,
            'midtrans_order_id' => 'RNS-VA-MANDIRI-01',
        ]);

        $mandiriResponse = $this->actingAs($customerUser)
            ->getJson("http://{$mainDomain}/payment/status/RNS-VA-MANDIRI-01");

        $mandiriResponse->assertOk();
        $mandiriResponse->assertJsonPath('data.payment_instruction.type', 'echannel');
        $mandiriResponse->assertJsonPath('data.payment_instruction.method_label', 'Mandiri Bill Payment');
        $mandiriResponse->assertJsonPath('data.payment_instruction.biller_code', '70012');
        $mandiriResponse->assertJsonPath('data.payment_instruction.bill_key', '990000000260');
        $mandiriResponse->assertJsonPath('data.payment_instruction.expiry_time', '2026-12-23 15:00:00');
    }

    /**
     * @return array<string, mixed>
     */
    private function validCheckoutPayload(Tour $tour, ?TourVariant $tourVariant): array
    {
        return [
            'tour_id' => $tour->id,
            'tour_variant_id' => $tourVariant?->id,
            'total_adult' => 2,
            'total_child' => 1,
            'booker' => [
                'name' => 'Rina Kartika',
                'email' => 'rina@example.com',
                'phone' => '081234567890',
                'note' => 'Kamar bersebelahan',
            ],
            'participants' => [
                [
                    'type' => PassengerType::Adult->value,
                    'name' => 'Rina Kartika',
                    'email' => 'rina@example.com',
                    'phone' => '081234567890',
                    'gender' => Gender::Female->value,
                    'birth_date' => '1993-05-10',
                ],
                [
                    'type' => PassengerType::Adult->value,
                    'name' => 'Budi Santoso',
                    'email' => 'budi@example.com',
                    'phone' => '081298765432',
                    'gender' => Gender::Male->value,
                    'birth_date' => '1991-09-20',
                ],
                [
                    'type' => PassengerType::Child->value,
                    'name' => 'Alya Santoso',
                    'email' => null,
                    'phone' => null,
                    'gender' => Gender::Female->value,
                    'birth_date' => '2018-02-14',
                ],
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    private function signedNotificationPayload(
        string $orderId,
        string $statusCode,
        string $grossAmount,
        string $transactionStatus,
        array $extra = [],
    ): array {
        return array_merge([
            'order_id' => $orderId,
            'status_code' => $statusCode,
            'gross_amount' => $grossAmount,
            'transaction_status' => $transactionStatus,
            'signature_key' => hash('sha512', $orderId.$statusCode.$grossAmount.self::TEST_SERVER_KEY),
        ], $extra);
    }
}
