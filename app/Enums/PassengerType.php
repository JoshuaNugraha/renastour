<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum PassengerType: string implements HasColor, HasLabel
{
    case Adult = 'adult';
    case Child = 'child';

    public function getLabel(): string
    {
        return match ($this) {
            self::Adult => 'Dewasa',
            self::Child => 'Anak',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Adult => 'info',
            self::Child => 'warning',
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
