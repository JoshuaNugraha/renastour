<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum SeoRobots: string implements HasLabel
{
    case IndexFollow = 'index, follow';
    case NoIndexFollow = 'noindex, follow';
    case IndexNoFollow = 'index, nofollow';
    case NoIndexNoFollow = 'noindex, nofollow';

    public function getLabel(): string
    {
        return match ($this) {
            self::IndexFollow => 'Index, Follow (Tampilkan di mesin pencari)',
            self::NoIndexFollow => 'No Index, Follow',
            self::IndexNoFollow => 'Index, No Follow',
            self::NoIndexNoFollow => 'No Index, No Follow (Sembunyikan dari mesin pencari)',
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
