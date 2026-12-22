<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\BillStatus;
use App\Enums\InvoiceStatus;
use App\Enums\MidtransFraudStatus;
use App\Enums\MidtransTransactionStatus;
use App\Enums\PassengerType;
use App\Exceptions\MidtransException;
use App\Models\Bill;
use App\Models\Invoice;
use App\Models\InvoiceDetail;
use App\Models\Tour;
use App\Models\TourVariant;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class PaymentService
{
    public function __construct(
        private readonly MidtransService $midtransService,
    ) {}

    /**
     * Create an invoice, passenger details, pending bill, and Midtrans Snap transaction.
     *
     * @param  array{
     *     tour_id: int,
     *     tour_variant_id?: ?int,
     *     total_adult: int,
     *     total_child: int,
     *     booker: array{
     *         name: string,
     *         email: string,
     *         phone: string,
     *         note?: ?string,
     *     },
     *     participants: list<array{
     *         type: string,
     *         name: string,
     *         email?: ?string,
     *         phone?: ?string,
     *         gender: string,
     *         birth_date: string,
     *     }>,
     * }  $validatedData
     * @return array{
     *     invoice_id: int,
     *     no_form: string,
     *     order_id: string,
     *     snap_token: string,
     *     redirect_url: string,
     *     make_payment_url: string,
     *     gross_amount: int,
     *     status: string,
     *     status_label: string,
     * }
     *
     * @throws MidtransException
     */
    public function createCheckoutTransaction(User $customerUser, array $validatedData): array
    {
        if (! $this->midtransService->isConfigured()) {
            throw MidtransException::notConfigured();
        }

        $tour = Tour::query()->active()->findOrFail((int) $validatedData['tour_id']);
        $tourVariantId = isset($validatedData['tour_variant_id']) && $validatedData['tour_variant_id'] !== null
            ? (int) $validatedData['tour_variant_id']
            : null;
        $tourVariant = $tourVariantId !== null
            ? TourVariant::query()
                ->active()
                ->where('tour_id', $tour->id)
                ->findOrFail($tourVariantId)
            : null;

        $totalAdult = (int) $validatedData['total_adult'];
        $totalChild = (int) $validatedData['total_child'];
        $priceAdult = (int) round((float) ($tourVariant !== null ? $tourVariant->price_adult : ($tour->price_adult ?? 0)));
        $priceChild = (int) round((float) ($tourVariant !== null ? $tourVariant->price_child : ($tour->price_child ?? $priceAdult)));
        $grossAmount = ($totalAdult * $priceAdult) + ($totalChild * $priceChild);

        if ($grossAmount <= 0) {
            throw new MidtransException('Total tagihan transaksi harus lebih besar dari Rp 0.', 422);
        }

        $booker = $validatedData['booker'];
        $participants = $validatedData['participants'];
        $expiryMinutes = max(1, (int) config('midtrans.expiry_duration_minutes', 1440));
        $now = now();
        $dueDate = $now->copy()->addMinutes($expiryMinutes)->toDateString();

        [$invoice, $bill] = DB::transaction(function () use (
            $customerUser,
            $tour,
            $tourVariant,
            $totalAdult,
            $totalChild,
            $priceAdult,
            $priceChild,
            $grossAmount,
            $booker,
            $participants,
            $now,
            $dueDate,
        ): array {
            $noForm = $this->generateUniqueNoForm();
            $midtransOrderId = $this->generateUniqueOrderId($noForm);

            $invoice = Invoice::query()->create([
                'no_form' => $noForm,
                'invoice_datetime' => $now,
                'user_id' => $customerUser->id,
                'tour_id' => $tour->id,
                'tour_variant_id' => $tourVariant?->id,
                'booker_name' => trim($booker['name']),
                'booker_email' => trim($booker['email']),
                'booker_phone' => trim($booker['phone']),
                'total_adult' => $totalAdult,
                'total_child' => $totalChild,
                'price_adult' => $priceAdult,
                'price_child' => $priceChild,
                'status' => InvoiceStatus::Pending,
                'total_amount' => $grossAmount,
                'total_tax' => 0,
                'discount1' => 0,
                'discount2' => 0,
                'total_discount' => 0,
                'subtotal_amount' => $grossAmount,
                'outstanding_amount' => $grossAmount,
                'payment_amount' => 0,
                'return_amount' => 0,
                'due_date' => $dueDate,
                'note' => isset($booker['note']) && trim((string) $booker['note']) !== ''
                    ? trim((string) $booker['note'])
                    : null,
            ]);

            foreach ($participants as $participant) {
                $passengerType = PassengerType::from($participant['type']);

                InvoiceDetail::query()->create([
                    'invoice_id' => $invoice->id,
                    'passenger_type' => $passengerType,
                    'passenger_name' => trim($participant['name']),
                    'passenger_info' => [
                        'email' => isset($participant['email']) && trim((string) $participant['email']) !== ''
                            ? trim((string) $participant['email'])
                            : null,
                        'phone' => isset($participant['phone']) && trim((string) $participant['phone']) !== ''
                            ? trim((string) $participant['phone'])
                            : null,
                        'gender' => $participant['gender'],
                        'birth_date' => $participant['birth_date'],
                    ],
                ]);
            }

            $bill = Bill::query()->create([
                'invoice_id' => $invoice->id,
                'bill_amount' => $grossAmount,
                'status' => BillStatus::Pending,
                'due_date' => $dueDate,
                'payment_method' => null,
                'midtrans_order_id' => $midtransOrderId,
            ]);

            return [$invoice, $bill];
        });

        $snapPayload = $this->buildSnapPayload(
            $invoice,
            $bill,
            $tour,
            $tourVariant,
            $totalAdult,
            $totalChild,
            $priceAdult,
            $priceChild,
            $grossAmount,
            $expiryMinutes,
        );

        try {
            $snapResponse = $this->midtransService->createSnapTransaction($snapPayload);
        } catch (Throwable $exception) {
            DB::transaction(static function () use ($invoice, $bill): void {
                $bill->update([
                    'status' => BillStatus::Failed,
                ]);
                $invoice->update([
                    'status' => InvoiceStatus::Failed,
                ]);
            });

            throw $exception;
        }

        $bill->update([
            'midtrans_snap_token' => $snapResponse['token'],
            'midtrans_redirect_url' => $snapResponse['redirect_url'],
        ]);

        return [
            'invoice_id' => (int) $invoice->id,
            'no_form' => (string) $invoice->no_form,
            'order_id' => (string) $bill->midtrans_order_id,
            'snap_token' => $snapResponse['token'],
            'redirect_url' => $snapResponse['redirect_url'],
            'make_payment_url' => route('visitor.make-payment', ['noForm' => (string) $invoice->no_form]),
            'gross_amount' => $grossAmount,
            'status' => $bill->status->value,
            'status_label' => $bill->status->getLabel(),
        ];
    }

    /**
     * Validate signature key and reconcile an incoming Midtrans HTTP notification webhook.
     *
     * @param  array<string, mixed>  $payload
     *
     * @throws MidtransException
     * @throws ModelNotFoundException
     */
    public function handleNotification(array $payload): Bill
    {
        $orderId = (string) ($payload['order_id'] ?? '');
        $statusCode = (string) ($payload['status_code'] ?? '');
        $grossAmount = (string) ($payload['gross_amount'] ?? '');
        $signatureKey = (string) ($payload['signature_key'] ?? '');

        if (! $this->midtransService->isValidSignatureKey($orderId, $statusCode, $grossAmount, $signatureKey)) {
            Log::warning('Rejected Midtrans notification with invalid signature key.', [
                'order_id' => $orderId,
                'status_code' => $statusCode,
            ]);

            throw MidtransException::invalidSignature($orderId);
        }

        return $this->reconcileMidtransPayload($payload);
    }

    /**
     * Resolve view data for the dedicated make-payment page, enforcing customer ownership and bill presence.
     *
     * @return array{
     *     invoice: array{
     *         id: int,
     *         no_form: string,
     *         tour_name: string,
     *         booker_name: string,
     *         booker_email: string,
     *         total_adult: int,
     *         total_child: int,
     *         total_amount: int,
     *         due_date: ?string,
     *     },
     *     payment: array{
     *         invoice_no_form: string,
     *         order_id: string,
     *         status: string,
     *         status_label: string,
     *         invoice_status: string,
     *         invoice_status_label: string,
     *         is_paid: bool,
     *         is_final: bool,
     *         gross_amount: int,
     *         payment_method: ?string,
     *         payment_date: ?string,
     *         snap_token: ?string,
     *         redirect_url: ?string,
     *         payment_instruction: ?array{
     *             type: string,
     *             method_label: string,
     *             bank: ?string,
     *             va_number: ?string,
     *             biller_code: ?string,
     *             bill_key: ?string,
     *             payment_code: ?string,
     *             store: ?string,
     *             expiry_time: ?string,
     *         },
     *     },
     *     midtrans: array{
     *         is_configured: bool,
     *         is_production: bool,
     *         client_key: string,
     *         snap_js_url: string,
     *     },
     * }
     *
     * @throws ModelNotFoundException
     */
    public function getMakePaymentViewData(User $customerUser, string $noForm): array
    {
        $invoice = Invoice::query()
            ->with(['tour:id,name,code,slug', 'latestBill'])
            ->where('no_form', $noForm)
            ->where('user_id', $customerUser->id)
            ->firstOrFail();

        $bill = $invoice->latestBill;

        if (! $bill instanceof Bill || $bill->midtrans_order_id === null || trim($bill->midtrans_order_id) === '') {
            throw (new ModelNotFoundException)->setModel(Bill::class);
        }

        $paymentData = $this->formatPaymentStatusPayload($invoice, $bill, false);

        return [
            'invoice' => [
                'id' => (int) $invoice->id,
                'no_form' => (string) $invoice->no_form,
                'tour_name' => (string) ($invoice->tour?->name ?? 'Paket Tour Renas Tour'),
                'booker_name' => (string) ($invoice->booker_name ?? $customerUser->name),
                'booker_email' => (string) ($invoice->booker_email ?? $customerUser->email),
                'total_adult' => (int) $invoice->total_adult,
                'total_child' => (int) $invoice->total_child,
                'total_amount' => (int) round((float) $invoice->total_amount),
                'due_date' => $invoice->due_date?->toDateString(),
            ],
            'payment' => [
                'invoice_no_form' => $paymentData['invoice_no_form'],
                'order_id' => $paymentData['order_id'],
                'status' => $paymentData['status'],
                'status_label' => $paymentData['status_label'],
                'invoice_status' => $paymentData['invoice_status'],
                'invoice_status_label' => $paymentData['invoice_status_label'],
                'is_paid' => $paymentData['is_paid'],
                'is_final' => $paymentData['is_final'],
                'gross_amount' => $paymentData['gross_amount'],
                'payment_method' => $paymentData['payment_method'],
                'payment_date' => $paymentData['payment_date'],
                'snap_token' => $paymentData['snap_token'],
                'redirect_url' => $paymentData['redirect_url'],
                'payment_instruction' => $paymentData['payment_instruction'],
            ],
            'midtrans' => [
                'is_configured' => $this->midtransService->isConfigured(),
                'is_production' => $this->midtransService->isProduction(),
                'client_key' => $this->midtransService->getClientKey(),
                'snap_js_url' => $this->midtransService->getSnapJsUrl(),
            ],
        ];
    }

    /**
     * Query and reconcile payment status for the authenticated customer's order ID.
     *
     * @return array{
     *     invoice_no_form: string,
     *     order_id: string,
     *     status: string,
     *     status_label: string,
     *     invoice_status: string,
     *     invoice_status_label: string,
     *     is_paid: bool,
     *     is_final: bool,
     *     synced: bool,
     *     gross_amount: int,
     *     payment_method: ?string,
     *     payment_date: ?string,
     *     snap_token: ?string,
     *     redirect_url: ?string,
     *     payment_instruction: ?array{
     *         type: string,
     *         method_label: string,
     *         bank: ?string,
     *         va_number: ?string,
     *         biller_code: ?string,
     *         bill_key: ?string,
     *         payment_code: ?string,
     *         store: ?string,
     *         expiry_time: ?string,
     *     },
     * }
     *
     * @throws ModelNotFoundException
     */
    public function syncOrderStatusForCustomer(User $customerUser, string $orderId): array
    {
        $bill = Bill::query()
            ->with('invoice')
            ->where('midtrans_order_id', $orderId)
            ->whereHas('invoice', static function ($query) use ($customerUser): void {
                $query->where('user_id', $customerUser->id);
            })
            ->firstOrFail();

        $synced = false;

        if (! $bill->status->isFinal() && $this->midtransService->isConfigured()) {
            try {
                $statusPayload = $this->midtransService->getTransactionStatus($orderId);

                if (
                    is_array($statusPayload)
                    && isset($statusPayload['transaction_status'], $statusPayload['gross_amount'])
                ) {
                    $statusPayload['order_id'] ??= $orderId;
                    $bill = $this->reconcileMidtransPayload($statusPayload);
                    $synced = true;
                }
            } catch (MidtransException $exception) {
                Log::warning('Unable to sync Midtrans transaction status for customer.', [
                    'order_id' => $orderId,
                    'message' => $exception->getMessage(),
                ]);
            }
        }

        $invoice = $bill->invoice;

        return $this->formatPaymentStatusPayload($invoice, $bill, $synced);
    }

    /**
     * Query Midtrans Core Status API and reconcile the latest bill and invoice status for backoffice admins.
     *
     * @return array{
     *     synced: bool,
     *     found_in_midtrans: bool,
     *     invoice_status: InvoiceStatus,
     *     bill_status: ?BillStatus,
     *     midtrans_order_id: ?string,
     *     midtrans_transaction_id: ?string,
     *     message: string,
     * }
     *
     * @throws MidtransException
     */
    public function syncInvoiceStatusForAdmin(Invoice $invoice): array
    {
        $bill = $invoice->latestBill()->first();

        if (! $bill instanceof Bill || $bill->midtrans_order_id === null || trim($bill->midtrans_order_id) === '') {
            return [
                'synced' => false,
                'found_in_midtrans' => false,
                'invoice_status' => $invoice->status,
                'bill_status' => $bill?->status,
                'midtrans_order_id' => null,
                'midtrans_transaction_id' => null,
                'message' => 'Invoice ini belum memiliki nomor order Midtrans.',
            ];
        }

        $orderId = trim($bill->midtrans_order_id);
        $statusPayload = $this->midtransService->getTransactionStatus($orderId);

        if ($statusPayload === null) {
            $invoice->refresh();
            $bill->refresh();

            return [
                'synced' => false,
                'found_in_midtrans' => false,
                'invoice_status' => $invoice->status,
                'bill_status' => $bill->status,
                'midtrans_order_id' => $bill->midtrans_order_id,
                'midtrans_transaction_id' => $bill->midtrans_transaction_id,
                'message' => 'Transaksi belum tercatat di Midtrans karena pelanggan belum memilih metode pembayaran.',
            ];
        }

        if (! isset($statusPayload['transaction_status'], $statusPayload['gross_amount'])) {
            return [
                'synced' => false,
                'found_in_midtrans' => false,
                'invoice_status' => $invoice->status,
                'bill_status' => $bill->status,
                'midtrans_order_id' => $bill->midtrans_order_id,
                'midtrans_transaction_id' => $bill->midtrans_transaction_id,
                'message' => 'Respons status transaksi dari Midtrans tidak lengkap.',
            ];
        }

        $statusPayload['order_id'] ??= $orderId;
        $reconciledBill = $this->reconcileMidtransPayload($statusPayload);
        $reconciledInvoice = $reconciledBill->invoice;

        return [
            'synced' => true,
            'found_in_midtrans' => true,
            'invoice_status' => $reconciledInvoice->status,
            'bill_status' => $reconciledBill->status,
            'midtrans_order_id' => $reconciledBill->midtrans_order_id,
            'midtrans_transaction_id' => $reconciledBill->midtrans_transaction_id,
            'message' => 'Status pembayaran diperbarui dari Midtrans: '.$reconciledInvoice->status->getLabel().'.',
        ];
    }

    /**
     * Resolve a human-readable payment method label from a bill's Midtrans payload or payment_method column.
     */
    public function resolvePaymentMethodLabel(?Bill $bill): ?string
    {
        if (! $bill instanceof Bill) {
            return null;
        }

        $instruction = $this->extractPaymentInstruction(
            is_array($bill->midtrans_payload) ? $bill->midtrans_payload : null,
            $bill->payment_method,
        );

        if ($instruction !== null) {
            return $instruction['method_label'];
        }

        $rawMethod = is_string($bill->payment_method) ? strtolower(trim($bill->payment_method)) : '';

        if ($rawMethod === '') {
            return null;
        }

        return match ($rawMethod) {
            'bca_va' => 'BCA Virtual Account',
            'bni_va' => 'BNI Virtual Account',
            'bri_va' => 'BRI Virtual Account',
            'permata_va' => 'Permata Virtual Account',
            'cimb_va' => 'CIMB Virtual Account',
            'qris' => 'QRIS',
            'gopay' => 'GoPay / QRIS',
            'shopeepay' => 'ShopeePay',
            'credit_card' => 'Kartu Kredit / Debit',
            'bank_transfer' => 'Transfer Bank (Virtual Account)',
            'echannel' => 'Mandiri Bill Payment',
            'cstore' => 'Gerai Retail',
            default => strtoupper(str_replace('_', ' ', $rawMethod)),
        };
    }

    /**
     * @return array{
     *     invoice_no_form: string,
     *     order_id: string,
     *     status: string,
     *     status_label: string,
     *     invoice_status: string,
     *     invoice_status_label: string,
     *     is_paid: bool,
     *     is_final: bool,
     *     synced: bool,
     *     gross_amount: int,
     *     payment_method: ?string,
     *     payment_date: ?string,
     *     snap_token: ?string,
     *     redirect_url: ?string,
     *     payment_instruction: ?array{
     *         type: string,
     *         method_label: string,
     *         bank: ?string,
     *         va_number: ?string,
     *         biller_code: ?string,
     *         bill_key: ?string,
     *         payment_code: ?string,
     *         store: ?string,
     *         expiry_time: ?string,
     *     },
     * }
     */
    private function formatPaymentStatusPayload(Invoice $invoice, Bill $bill, bool $synced): array
    {
        return [
            'invoice_no_form' => (string) $invoice->no_form,
            'order_id' => (string) $bill->midtrans_order_id,
            'status' => $bill->status->value,
            'status_label' => $bill->status->getLabel(),
            'invoice_status' => $invoice->status->value,
            'invoice_status_label' => $invoice->status->getLabel(),
            'is_paid' => $bill->status->isPaid(),
            'is_final' => $bill->status->isFinal(),
            'synced' => $synced,
            'gross_amount' => (int) round((float) $bill->bill_amount),
            'payment_method' => $bill->payment_method,
            'payment_date' => $bill->payment_date?->toIso8601String(),
            'snap_token' => $bill->status->isFinal() ? null : $bill->midtrans_snap_token,
            'redirect_url' => $bill->status->isFinal() ? null : $bill->midtrans_redirect_url,
            'payment_instruction' => $this->extractPaymentInstruction(
                is_array($bill->midtrans_payload) ? $bill->midtrans_payload : null,
                $bill->payment_method,
            ),
        ];
    }

    /**
     * Extract Virtual Account / bill payment / channel instructions from the latest Midtrans payload.
     *
     * @param  ?array<string, mixed>  $payload
     * @return ?array{
     *     type: string,
     *     method_label: string,
     *     bank: ?string,
     *     va_number: ?string,
     *     biller_code: ?string,
     *     bill_key: ?string,
     *     payment_code: ?string,
     *     store: ?string,
     *     expiry_time: ?string,
     * }
     */
    private function extractPaymentInstruction(?array $payload, ?string $fallbackPaymentMethod): ?array
    {
        if ($payload === null) {
            return null;
        }

        $expiryTime = isset($payload['expiry_time']) && is_string($payload['expiry_time']) && trim($payload['expiry_time']) !== ''
            ? trim($payload['expiry_time'])
            : null;

        if (is_array($payload['va_numbers'] ?? null) && $payload['va_numbers'] !== []) {
            $firstVa = $payload['va_numbers'][0] ?? null;

            if (is_array($firstVa)) {
                $vaNumber = is_string($firstVa['va_number'] ?? null) ? trim($firstVa['va_number']) : '';
                $bank = is_string($firstVa['bank'] ?? null) ? strtoupper(trim($firstVa['bank'])) : '';

                if ($vaNumber !== '') {
                    return [
                        'type' => 'virtual_account',
                        'method_label' => $bank !== '' ? "{$bank} Virtual Account" : 'Virtual Account',
                        'bank' => $bank !== '' ? $bank : null,
                        'va_number' => $vaNumber,
                        'biller_code' => null,
                        'bill_key' => null,
                        'payment_code' => null,
                        'store' => null,
                        'expiry_time' => $expiryTime,
                    ];
                }
            }
        }

        $permataVa = is_string($payload['permata_va_number'] ?? null) ? trim($payload['permata_va_number']) : '';
        if ($permataVa !== '') {
            return [
                'type' => 'virtual_account',
                'method_label' => 'Permata Virtual Account',
                'bank' => 'PERMATA',
                'va_number' => $permataVa,
                'biller_code' => null,
                'bill_key' => null,
                'payment_code' => null,
                'store' => null,
                'expiry_time' => $expiryTime,
            ];
        }

        $billKey = is_string($payload['bill_key'] ?? null) ? trim($payload['bill_key']) : '';
        $billerCode = is_string($payload['biller_code'] ?? null) ? trim($payload['biller_code']) : '';
        if ($billKey !== '') {
            return [
                'type' => 'echannel',
                'method_label' => 'Mandiri Bill Payment',
                'bank' => 'MANDIRI',
                'va_number' => $billKey,
                'biller_code' => $billerCode !== '' ? $billerCode : null,
                'bill_key' => $billKey,
                'payment_code' => null,
                'store' => null,
                'expiry_time' => $expiryTime,
            ];
        }

        $paymentCode = is_string($payload['payment_code'] ?? null) ? trim($payload['payment_code']) : '';
        if ($paymentCode !== '') {
            $store = is_string($payload['store'] ?? null) && trim($payload['store']) !== ''
                ? ucfirst(strtolower(trim($payload['store'])))
                : 'Gerai Retail';

            return [
                'type' => 'cstore',
                'method_label' => $store,
                'bank' => null,
                'va_number' => null,
                'biller_code' => null,
                'bill_key' => null,
                'payment_code' => $paymentCode,
                'store' => $store,
                'expiry_time' => $expiryTime,
            ];
        }

        $paymentType = is_string($payload['payment_type'] ?? null) && trim($payload['payment_type']) !== ''
            ? strtolower(trim($payload['payment_type']))
            : (is_string($fallbackPaymentMethod) ? strtolower(trim($fallbackPaymentMethod)) : '');

        if ($paymentType === '') {
            return null;
        }

        $methodLabel = match ($paymentType) {
            'qris' => 'QRIS',
            'gopay' => 'GoPay / QRIS',
            'shopeepay' => 'ShopeePay',
            'credit_card' => 'Kartu Kredit / Debit',
            'bank_transfer' => 'Transfer Bank (Virtual Account)',
            'echannel' => 'Mandiri Bill Payment',
            'cstore' => 'Gerai Retail',
            default => strtoupper(str_replace('_', ' ', $paymentType)),
        };

        return [
            'type' => $paymentType,
            'method_label' => $methodLabel,
            'bank' => is_string($payload['bank'] ?? null) && trim($payload['bank']) !== ''
                ? strtoupper(trim($payload['bank']))
                : null,
            'va_number' => null,
            'biller_code' => null,
            'bill_key' => null,
            'payment_code' => null,
            'store' => null,
            'expiry_time' => $expiryTime,
        ];
    }

    /**
     * Idempotently reconcile a verified Midtrans transaction payload against the Bill and parent Invoice.
     *
     * @param  array<string, mixed>  $payload
     *
     * @throws MidtransException
     * @throws ModelNotFoundException
     */
    private function reconcileMidtransPayload(array $payload): Bill
    {
        $orderId = (string) ($payload['order_id'] ?? '');
        $transactionStatusValue = strtolower(trim((string) ($payload['transaction_status'] ?? '')));
        $transactionStatus = MidtransTransactionStatus::tryFrom($transactionStatusValue);

        if ($transactionStatus === null) {
            throw new MidtransException(
                'Status transaksi Midtrans tidak dikenali.',
                422,
                ['order_id' => $orderId, 'transaction_status' => $transactionStatusValue],
            );
        }

        $fraudStatusRaw = isset($payload['fraud_status']) && is_string($payload['fraud_status'])
            ? strtolower(trim($payload['fraud_status']))
            : '';
        $fraudStatus = $fraudStatusRaw !== '' ? MidtransFraudStatus::tryFrom($fraudStatusRaw) : null;

        return DB::transaction(function () use ($orderId, $payload, $transactionStatus, $fraudStatus): Bill {
            $bill = Bill::query()
                ->where('midtrans_order_id', $orderId)
                ->lockForUpdate()
                ->firstOrFail();

            $invoice = Invoice::query()
                ->whereKey($bill->invoice_id)
                ->lockForUpdate()
                ->firstOrFail();

            $expectedAmount = (int) round((float) $bill->bill_amount);
            $receivedAmount = (int) round((float) ($payload['gross_amount'] ?? 0));

            if ($receivedAmount !== $expectedAmount) {
                Log::warning('Rejected Midtrans payload due to gross_amount mismatch.', [
                    'order_id' => $orderId,
                    'expected_amount' => $expectedAmount,
                    'received_amount' => $receivedAmount,
                ]);

                throw MidtransException::amountMismatch($orderId, $expectedAmount, $receivedAmount);
            }

            $nextBillStatus = $this->midtransService->resolveBillStatus($transactionStatus, $fraudStatus);

            if ($bill->status === BillStatus::Paid && $nextBillStatus !== BillStatus::Refunded) {
                $resolvedStatus = BillStatus::Paid;
            } else {
                $resolvedStatus = $nextBillStatus;
            }

            $transactionId = isset($payload['transaction_id']) && is_string($payload['transaction_id']) && trim($payload['transaction_id']) !== ''
                ? trim($payload['transaction_id'])
                : $bill->midtrans_transaction_id;

            $paymentType = isset($payload['payment_type']) && is_string($payload['payment_type']) && trim($payload['payment_type']) !== ''
                ? Str::limit(trim($payload['payment_type']), 50, '')
                : $bill->payment_method;

            $paymentDate = $bill->payment_date;
            if ($resolvedStatus === BillStatus::Paid && $paymentDate === null) {
                $settlementTime = is_string($payload['settlement_time'] ?? null) ? $payload['settlement_time'] : null;
                $transactionTime = is_string($payload['transaction_time'] ?? null) ? $payload['transaction_time'] : null;
                $paymentDate = $this->midtransService->parseMidtransTimestamp($settlementTime)
                    ?? $this->midtransService->parseMidtransTimestamp($transactionTime)
                    ?? now();
            }

            $sanitizedPayload = $payload;
            unset($sanitizedPayload['signature_key']);

            $bill->fill([
                'status' => $resolvedStatus,
                'payment_method' => $paymentType,
                'payment_reference' => $transactionId ?? $bill->payment_reference,
                'payment_date' => $paymentDate,
                'midtrans_transaction_id' => $transactionId,
                'midtrans_transaction_status' => $transactionStatus,
                'midtrans_fraud_status' => $fraudStatus,
                'midtrans_payload' => $sanitizedPayload,
            ]);
            $bill->save();

            $this->syncInvoiceFinancialSummary($invoice, $resolvedStatus);

            $bill->setRelation('invoice', $invoice);

            return $bill;
        });
    }

    private function syncInvoiceFinancialSummary(Invoice $invoice, BillStatus $latestBillStatus): void
    {
        $paidAmount = (float) $invoice->bills()
            ->where('status', BillStatus::Paid->value)
            ->sum('bill_amount');

        $refundedAmount = (float) $invoice->bills()
            ->where('status', BillStatus::Refunded->value)
            ->sum('bill_amount');

        $totalAmount = (float) $invoice->total_amount;
        $outstandingAmount = max(0.0, $totalAmount - $paidAmount);

        $invoiceStatus = match (true) {
            $totalAmount > 0 && $paidAmount >= $totalAmount => InvoiceStatus::Paid,
            $paidAmount > 0 => InvoiceStatus::Partial,
            $latestBillStatus === BillStatus::Refunded && $refundedAmount > 0 => InvoiceStatus::Refunded,
            $latestBillStatus === BillStatus::Expired => InvoiceStatus::Expired,
            $latestBillStatus === BillStatus::Cancelled => InvoiceStatus::Cancelled,
            $latestBillStatus === BillStatus::Failed => InvoiceStatus::Failed,
            default => InvoiceStatus::Pending,
        };

        $invoice->fill([
            'status' => $invoiceStatus,
            'payment_amount' => $paidAmount,
            'outstanding_amount' => $outstandingAmount,
            'return_amount' => $refundedAmount,
        ]);
        $invoice->save();
    }

    /**
     * @return array<string, mixed>
     */
    private function buildSnapPayload(
        Invoice $invoice,
        Bill $bill,
        Tour $tour,
        ?TourVariant $tourVariant,
        int $totalAdult,
        int $totalChild,
        int $priceAdult,
        int $priceChild,
        int $grossAmount,
        int $expiryMinutes,
    ): array {
        $itemCodePrefix = $tourVariant !== null ? $tourVariant->code : $tour->code;
        $cleanTourName = str_replace('|', '-', trim($tour->name));
        $itemDetails = [];

        if ($totalAdult > 0) {
            $itemDetails[] = [
                'id' => Str::limit($itemCodePrefix.'-ADULT', 50, ''),
                'price' => $priceAdult,
                'quantity' => $totalAdult,
                'name' => Str::limit($cleanTourName.' (Dewasa)', 50, ''),
            ];
        }

        if ($totalChild > 0) {
            $itemDetails[] = [
                'id' => Str::limit($itemCodePrefix.'-CHILD', 50, ''),
                'price' => $priceChild,
                'quantity' => $totalChild,
                'name' => Str::limit($cleanTourName.' (Anak)', 50, ''),
            ];
        }

        [$firstName, $lastName] = $this->splitFullName((string) $invoice->booker_name);

        return [
            'transaction_details' => [
                'order_id' => (string) $bill->midtrans_order_id,
                'gross_amount' => $grossAmount,
            ],
            'item_details' => $itemDetails,
            'customer_details' => array_filter([
                'first_name' => $firstName,
                'last_name' => $lastName !== '' ? $lastName : null,
                'email' => (string) $invoice->booker_email,
                'phone' => (string) $invoice->booker_phone,
            ], static fn (mixed $value): bool => $value !== null && $value !== ''),
            'credit_card' => [
                'secure' => (bool) config('midtrans.is_3ds', true),
            ],
            'expiry' => [
                'unit' => 'minutes',
                'duration' => $expiryMinutes,
            ],
            'callbacks' => [
                'finish' => route('visitor.make-payment', [
                    'noForm' => (string) $invoice->no_form,
                ]),
            ],
        ];
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function splitFullName(string $fullName): array
    {
        $normalizedName = preg_replace('/\s+/', ' ', trim($fullName)) ?? trim($fullName);

        if ($normalizedName === '') {
            return ['Customer', ''];
        }

        $parts = explode(' ', $normalizedName, 2);

        return [
            Str::limit($parts[0], 255, ''),
            isset($parts[1]) ? Str::limit($parts[1], 255, '') : '',
        ];
    }

    private function generateUniqueNoForm(): string
    {
        $dateSegment = now()->format('Ymd');

        do {
            $candidate = 'RNS-'.$dateSegment.'-'.strtoupper(Str::random(6));
        } while (Invoice::query()->where('no_form', $candidate)->exists());

        return $candidate;
    }

    private function generateUniqueOrderId(string $noForm): string
    {
        $attempt = 1;

        do {
            $suffix = str_pad((string) $attempt, 2, '0', STR_PAD_LEFT);
            $candidate = Str::limit($noForm, 46, '').'-'.$suffix;
            $attempt++;
        } while (Bill::query()->where('midtrans_order_id', $candidate)->exists());

        return $candidate;
    }
}
