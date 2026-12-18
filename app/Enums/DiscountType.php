<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum DiscountType: string implements HasLabel
{
    case Amount = 'amount';
    case Percentage = 'percentage';

    public function getLabel(): string
    {
        return match ($this) {
            self::Amount => 'Amount',
            self::Percentage => 'Percentage',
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
