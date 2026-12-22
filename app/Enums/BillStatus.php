<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum BillStatus: string implements HasColor, HasLabel
{
    case Pending = 'pending';
    case Paid = 'paid';
    case Challenge = 'challenge';
    case Expired = 'expired';
    case Failed = 'failed';
    case Cancelled = 'cancelled';
    case Refunded = 'refunded';

    public function getLabel(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu Pembayaran',
            self::Paid => 'Pembayaran Berhasil',
            self::Challenge => 'Dalam Verifikasi',
            self::Expired => 'Pembayaran Kedaluwarsa',
            self::Failed => 'Pembayaran Gagal',
            self::Cancelled => 'Pembayaran Dibatalkan',
            self::Refunded => 'Dana Dikembalikan',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Paid => 'success',
            self::Pending => 'warning',
            self::Challenge, self::Refunded => 'info',
            self::Expired, self::Cancelled => 'gray',
            self::Failed => 'danger',
        };
    }

    public function isPaid(): bool
    {
        return $this === self::Paid;
    }

    public function isFinal(): bool
    {
        return in_array($this, [
            self::Paid,
            self::Expired,
            self::Failed,
            self::Cancelled,
            self::Refunded,
        ], true);
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
