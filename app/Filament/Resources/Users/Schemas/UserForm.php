<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users\Schemas;

use App\Enums\UserRole;
use App\Filament\Schemas\PasswordField;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Informasi User')
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    TextInput::make('name')
                        ->label('Nama')
                        ->required()
                        ->maxLength(255),
                    TextInput::make('email')
                        ->label('Email')
                        ->email()
                        ->required()
                        ->maxLength(255)
                        ->unique(ignoreRecord: true),
                    Select::make('role')
                        ->label('Role')
                        ->options(UserRole::backofficeOptions())
                        ->in(UserRole::backofficeValues())
                        ->required()
                        ->native(false),
                    PasswordField::make(),
                    Toggle::make('is_email_verified')
                        ->label('Email Terverifikasi')
                        ->default(true)
                        ->inline(false)
                        ->columnSpanFull(),
                ]),
        ]);
    }
}
