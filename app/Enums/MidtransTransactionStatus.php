<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum MidtransTransactionStatus: string implements HasColor, HasLabel
{
    case Capture = 'capture';
    case Settlement = 'settlement';
    case Pending = 'pending';
    case Deny = 'deny';
    case Cancel = 'cancel';
    case Expire = 'expire';
    case Failure = 'failure';
    case Refund = 'refund';
    case PartialRefund = 'partial_refund';
    case Authorize = 'authorize';

    public function getLabel(): string
    {
        return match ($this) {
            self::Capture => 'Capture',
            self::Settlement => 'Settlement',
            self::Pending => 'Pending',
            self::Deny => 'Deny',
            self::Cancel => 'Cancel',
            self::Expire => 'Expire',
            self::Failure => 'Failure',
            self::Refund => 'Refund',
            self::PartialRefund => 'Partial Refund',
            self::Authorize => 'Authorize',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Capture, self::Settlement => 'success',
            self::Pending => 'warning',
            self::Authorize, self::Refund, self::PartialRefund => 'info',
            self::Cancel, self::Expire => 'gray',
            self::Deny, self::Failure => 'danger',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
