<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;
use Throwable;

class MidtransException extends RuntimeException
{
    /**
     * @param  array<string, mixed>  $contextData
     */
    public function __construct(
        string $message,
        public readonly int $httpStatus = 502,
        private readonly array $contextData = [],
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, $httpStatus, $previous);
    }

    public static function notConfigured(): self
    {
        return new self(
            'Layanan pembayaran online sedang tidak tersedia untuk sementara waktu. Silakan coba beberapa saat lagi.',
            503,
        );
    }

    public static function invalidSignature(string $orderId): self
    {
        return new self(
            'Signature key notifikasi Midtrans tidak valid.',
            403,
            ['order_id' => $orderId],
        );
    }

    public static function amountMismatch(string $orderId, int $expectedAmount, int $receivedAmount): self
    {
        return new self(
            'Nominal transaksi Midtrans tidak sesuai dengan tagihan.',
            422,
            [
                'order_id' => $orderId,
                'expected_amount' => $expectedAmount,
                'received_amount' => $receivedAmount,
            ],
        );
    }

    /**
     * @param  list<string>  $errorMessages
     */
    public static function apiError(
        string $message,
        ?string $orderId = null,
        int $remoteStatus = 502,
        array $errorMessages = [],
        ?Throwable $previous = null,
    ): self {
        return new self(
            $message,
            502,
            array_filter([
                'order_id' => $orderId,
                'remote_status' => $remoteStatus,
                'error_messages' => $errorMessages,
            ], static fn (mixed $value): bool => $value !== null && $value !== []),
            $previous,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function context(): array
    {
        return $this->contextData;
    }
}
