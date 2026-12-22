<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\BillStatus;
use App\Enums\MidtransFraudStatus;
use App\Enums\MidtransTransactionStatus;
use App\Exceptions\MidtransException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Throwable;

class MidtransService
{
    private const string MIDTRANS_TIMEZONE = 'Asia/Jakarta';

    public function isConfigured(): bool
    {
        return $this->getServerKey() !== '' && $this->getClientKey() !== '';
    }

    public function isProduction(): bool
    {
        return (bool) config('midtrans.is_production', false);
    }

    public function getClientKey(): string
    {
        return trim((string) config('midtrans.client_key', ''));
    }

    public function getServerKey(): string
    {
        return trim((string) config('midtrans.server_key', ''));
    }

    public function getSignatureSecretKey(): string
    {
        $signatureSecretKey = trim((string) config('midtrans.signature_secret_key', ''));

        if ($signatureSecretKey !== '') {
            return $signatureSecretKey;
        }

        return $this->getServerKey();
    }

    public function getSnapJsUrl(): string
    {
        $configuredUrl = trim((string) config('midtrans.snap_js_url', ''));

        if ($configuredUrl !== '') {
            return $configuredUrl;
        }

        return $this->isProduction()
            ? 'https://app.midtrans.com/snap/snap.js'
            : 'https://app.sandbox.midtrans.com/snap/snap.js';
    }

    public function getSnapUrl(): string
    {
        $configuredUrl = trim((string) config('midtrans.snap_url', ''));

        if ($configuredUrl !== '') {
            return $configuredUrl;
        }

        return $this->isProduction()
            ? 'https://app.midtrans.com/snap/v1/transactions'
            : 'https://app.sandbox.midtrans.com/snap/v1/transactions';
    }

    public function getApiBaseUrl(): string
    {
        $configuredUrl = trim((string) config('midtrans.api_base_url', ''));

        if ($configuredUrl !== '') {
            return rtrim($configuredUrl, '/');
        }

        return $this->isProduction()
            ? 'https://api.midtrans.com'
            : 'https://api.sandbox.midtrans.com';
    }

    /**
     * Create a Midtrans Snap transaction and return the Snap token and redirect URL.
     *
     * @param  array<string, mixed>  $payload
     * @return array{token: string, redirect_url: string}
     *
     * @throws MidtransException
     */
    public function createSnapTransaction(array $payload): array
    {
        $serverKey = $this->getServerKey();

        if ($serverKey === '') {
            throw MidtransException::notConfigured();
        }

        $orderId = is_array($payload['transaction_details'] ?? null)
            ? (string) ($payload['transaction_details']['order_id'] ?? '')
            : '';

        try {
            $response = Http::acceptJson()
                ->asJson()
                ->withBasicAuth($serverKey, '')
                ->connectTimeout((int) config('midtrans.connect_timeout', 5))
                ->timeout((int) config('midtrans.timeout', 15))
                ->post($this->getSnapUrl(), $payload);
        } catch (ConnectionException $exception) {
            throw MidtransException::apiError(
                'Tidak dapat terhubung ke layanan pembayaran. Silakan coba beberapa saat lagi.',
                $orderId !== '' ? $orderId : null,
                504,
                [],
                $exception,
            );
        }

        if (! $response->successful()) {
            $body = $response->json();
            $errorMessages = is_array($body) && is_array($body['error_messages'] ?? null)
                ? array_values(array_map(static fn (mixed $item): string => (string) $item, $body['error_messages']))
                : [];

            throw MidtransException::apiError(
                'Gagal memproses transaksi pembayaran. Silakan coba beberapa saat lagi.',
                $orderId !== '' ? $orderId : null,
                $response->status(),
                $errorMessages,
            );
        }

        $responseData = $response->json();
        $snapToken = is_array($responseData) && is_string($responseData['token'] ?? null)
            ? trim($responseData['token'])
            : '';
        $redirectUrl = is_array($responseData) && is_string($responseData['redirect_url'] ?? null)
            ? trim($responseData['redirect_url'])
            : '';

        if ($snapToken === '' || $redirectUrl === '') {
            throw MidtransException::apiError(
                'Layanan pembayaran sedang mengalami kendala. Silakan coba beberapa saat lagi.',
                $orderId !== '' ? $orderId : null,
                $response->status(),
            );
        }

        return [
            'token' => $snapToken,
            'redirect_url' => $redirectUrl,
        ];
    }

    /**
     * Fetch the latest transaction status from Midtrans Core Status API (GET /v2/{order_id}/status).
     * Returns null when the customer has not selected a payment method in Snap yet (404).
     *
     * @return ?array<string, mixed>
     *
     * @throws MidtransException
     */
    public function getTransactionStatus(string $orderId): ?array
    {
        $serverKey = $this->getServerKey();

        if ($serverKey === '') {
            throw MidtransException::notConfigured();
        }

        $statusUrl = $this->getApiBaseUrl().'/v2/'.rawurlencode($orderId).'/status';

        try {
            $response = Http::acceptJson()
                ->withBasicAuth($serverKey, '')
                ->connectTimeout((int) config('midtrans.connect_timeout', 5))
                ->timeout((int) config('midtrans.timeout', 15))
                ->retry(
                    [100, 300],
                    0,
                    static fn (Throwable $exception): bool => $exception instanceof ConnectionException
                        || ($exception instanceof RequestException
                            && ($exception->response->serverError() || $exception->response->status() === 429)),
                    throw: false,
                )
                ->get($statusUrl);
        } catch (ConnectionException $exception) {
            throw MidtransException::apiError(
                'Gagal memeriksa status pembayaran. Silakan coba beberapa saat lagi.',
                $orderId,
                504,
                [],
                $exception,
            );
        }

        if ($response->notFound()) {
            return null;
        }

        if (! $response->successful()) {
            throw MidtransException::apiError(
                'Gagal memeriksa status pembayaran. Silakan coba beberapa saat lagi.',
                $orderId,
                $response->status(),
            );
        }

        $responseData = $response->json();

        if (! is_array($responseData)) {
            return null;
        }

        if ((string) ($responseData['status_code'] ?? '') === '404') {
            return null;
        }

        return $responseData;
    }

    public function generateSignatureKey(string $orderId, string $statusCode, string $grossAmount): string
    {
        return hash('sha512', $orderId.$statusCode.$grossAmount.$this->getSignatureSecretKey());
    }

    public function isValidSignatureKey(
        string $orderId,
        string $statusCode,
        string $grossAmount,
        string $signatureKey,
    ): bool {
        if ($this->getSignatureSecretKey() === '' || $signatureKey === '') {
            return false;
        }

        return hash_equals(
            $this->generateSignatureKey($orderId, $statusCode, $grossAmount),
            $signatureKey,
        );
    }

    public function resolveBillStatus(
        MidtransTransactionStatus $transactionStatus,
        ?MidtransFraudStatus $fraudStatus = null,
    ): BillStatus {
        return match ($transactionStatus) {
            MidtransTransactionStatus::Capture => match ($fraudStatus) {
                MidtransFraudStatus::Deny => BillStatus::Failed,
                MidtransFraudStatus::Challenge => BillStatus::Challenge,
                default => BillStatus::Paid,
            },
            MidtransTransactionStatus::Settlement => BillStatus::Paid,
            MidtransTransactionStatus::Pending, MidtransTransactionStatus::Authorize => BillStatus::Pending,
            MidtransTransactionStatus::Deny, MidtransTransactionStatus::Failure => BillStatus::Failed,
            MidtransTransactionStatus::Cancel => BillStatus::Cancelled,
            MidtransTransactionStatus::Expire => BillStatus::Expired,
            MidtransTransactionStatus::Refund, MidtransTransactionStatus::PartialRefund => BillStatus::Refunded,
        };
    }

    public function parseMidtransTimestamp(?string $timestamp): ?Carbon
    {
        if ($timestamp === null || trim($timestamp) === '') {
            return null;
        }

        try {
            return Carbon::parse($timestamp, self::MIDTRANS_TIMEZONE)
                ->setTimezone((string) config('app.timezone', 'UTC'));
        } catch (Throwable) {
            return null;
        }
    }
}
