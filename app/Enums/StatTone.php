<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum StatTone: string implements HasLabel
{
    case Azure = 'azure';
    case Gold = 'gold';

    public function getLabel(): string
    {
        return match ($this) {
            self::Azure => 'Biru Azure',
            self::Gold => 'Emas Gold',
        };
    }

    public function cssColor(): string
    {
        return match ($this) {
            self::Azure => 'var(--azure)',
            self::Gold => 'var(--gold-hover)',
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
