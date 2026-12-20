<?php

declare(strict_types=1);

namespace App\Filament\Resources\Customers\Schemas;

use App\Filament\Schemas\PasswordField;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class CustomerForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Informasi Customer')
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
                    PasswordField::make(),
                    Toggle::make('is_email_verified')
                        ->label('Email Terverifikasi')
                        ->default(true)
                        ->inline(false),
                ]),
        ]);
    }
}
