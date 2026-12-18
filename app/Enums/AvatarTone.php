<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum AvatarTone: string implements HasLabel
{
    case Azure = 'azure';
    case Gold = 'gold';
    case Twilight = 'twilight';

    public function getLabel(): string
    {
        return match ($this) {
            self::Azure => 'Biru Azure',
            self::Gold => 'Emas Gold',
            self::Twilight => 'Biru Gelap Twilight',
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
