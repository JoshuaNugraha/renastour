<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum NavigationGroup: string implements HasLabel
{
    case Tours = 'tours';
    case Transactions = 'transactions';
    case Galleries = 'galleries';
    case Settings = 'settings';

    public function getLabel(): string
    {
        return match ($this) {
            self::Tours => 'Tours',
            self::Transactions => 'Transaksi',
            self::Galleries => 'Galleries',
            self::Settings => 'Settings',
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
