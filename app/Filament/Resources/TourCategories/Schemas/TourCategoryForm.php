<?php

declare(strict_types=1);

namespace App\Filament\Resources\TourCategories\Schemas;

use App\Filament\Schemas\SeoSection;
use App\Models\TourCategory;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class TourCategoryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Informasi Kategori Tour')
                ->description('Kelola kategori destinasi yang digunakan pada katalog paket tour dan portal Home.')
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    TextInput::make('name')
                        ->label('Nama Kategori')
                        ->required()
                        ->maxLength(255)
                        ->unique(table: TourCategory::class, column: 'name', ignoreRecord: true)
                        ->live(onBlur: true)
                        ->afterStateUpdated(static function (Get $get, Set $set, ?string $state, ?TourCategory $record): void {
                            if ($record !== null && filled($get('slug'))) {
                                return;
                            }

                            $set('slug', Str::slug($state ?? ''));
                        })
                        ->placeholder('Contoh: Singapore'),
                    TextInput::make('slug')
                        ->label('Slug')
                        ->required()
                        ->maxLength(255)
                        ->alphaDash()
                        ->unique(table: TourCategory::class, column: 'slug', ignoreRecord: true)
                        ->helperText('Otomatis dibuat dari nama kategori dan digunakan untuk URL filter.')
                        ->placeholder('Contoh: singapore'),
                ]),
            SeoSection::make('Atur metadata SEO untuk halaman kategori tour (mis. /tours?cat=singapore).'),
        ]);
    }
}
