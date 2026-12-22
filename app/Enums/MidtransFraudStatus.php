<?php

declare(strict_types=1);

namespace App\Enums;

enum MidtransFraudStatus: string
{
    case Accept = 'accept';
    case Challenge = 'challenge';
    case Deny = 'deny';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
