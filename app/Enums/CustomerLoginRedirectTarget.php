<?php

declare(strict_types=1);

namespace App\Enums;

enum CustomerLoginRedirectTarget: string
{
    case Participants = 'participants';
    case Payment = 'payment';

    public function resolveUrl(): string
    {
        return match ($this) {
            self::Participants => route('visitor.participants'),
            self::Payment => route('visitor.payment'),
        };
    }
}
