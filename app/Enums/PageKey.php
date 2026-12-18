<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum PageKey: string implements HasLabel
{
    case Home = 'home';
    case Footer = 'footer';

    public function getLabel(): string
    {
        return match ($this) {
            self::Home => 'Home',
            self::Footer => 'Footer',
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
