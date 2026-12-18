<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum EduIcon: string implements HasLabel
{
    case Passport = 'passport';
    case Sun = 'sun';
    case Plane = 'plane';
    case Luggage = 'luggage';
    case Shield = 'shield';
    case Wallet = 'wallet';

    public function getLabel(): string
    {
        return match ($this) {
            self::Passport => 'Paspor / Dokumen',
            self::Sun => 'Matahari / Cuaca',
            self::Plane => 'Pesawat / Rute',
            self::Luggage => 'Koper / Bagasi',
            self::Shield => 'Asuransi / Keamanan',
            self::Wallet => 'Biaya / Pembayaran',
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
