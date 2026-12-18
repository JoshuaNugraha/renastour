<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum Gender: string implements HasLabel
{
    case Male = 'MALE';
    case Female = 'FEMALE';

    public function getLabel(?string $locale = null): string
    {
        $activeLocale = strtolower($locale ?? app()->getLocale());

        if (str_starts_with($activeLocale, 'id')) {
            return match ($this) {
                self::Male => 'Laki-laki',
                self::Female => 'Perempuan',
            };
        }

        return match ($this) {
            self::Male => 'Male',
            self::Female => 'Female',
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
