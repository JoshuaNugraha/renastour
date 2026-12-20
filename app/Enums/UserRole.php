<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum UserRole: string implements HasLabel
{
    case SuperAdmin = 'super_admin';
    case Admin = 'admin';
    case Employee = 'employee';
    case Customer = 'customer';

    public function getLabel(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super Admin',
            self::Admin => 'Admin',
            self::Employee => 'Employee',
            self::Customer => 'Customer',
        };
    }

    /**
     * @return list<self>
     */
    public static function backofficeRoles(): array
    {
        return [
            self::SuperAdmin,
            self::Admin,
            self::Employee,
        ];
    }

    /**
     * @return list<string>
     */
    public static function backofficeValues(): array
    {
        return array_column(self::backofficeRoles(), 'value');
    }

    /**
     * @return array<string, string>
     */
    public static function backofficeOptions(): array
    {
        $options = [];

        foreach (self::backofficeRoles() as $userRole) {
            $options[$userRole->value] = $userRole->getLabel();
        }

        return $options;
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
