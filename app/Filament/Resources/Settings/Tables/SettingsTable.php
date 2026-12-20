<?php

declare(strict_types=1);

namespace App\Filament\Resources\Settings\Tables;

use App\Enums\PageKey;
use App\Models\Page;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SettingsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('id')
            ->columns([
                TextColumn::make('page')
                    ->label('Halaman')
                    ->badge()
                    ->searchable()
                    ->sortable(),
                TextColumn::make('description')
                    ->label('Keterangan')
                    ->state(static fn (Page $record): string => match ($record->page) {
                        PageKey::Home => 'Hero slider, portal grid, edukasi tour, dan testimoni.',
                        PageKey::Footer => 'Kontak & perusahaan, navigasi, destinasi populer, metode pembayaran, dan copyright.',
                        PageKey::CompanyProfile => 'Banner, cerita perusahaan, statistik, serta visi, misi, dan informasi kantor.',
                    })
                    ->wrap(),
                TextColumn::make('updater.name')
                    ->label('Updated By')
                    ->placeholder('System')
                    ->toggleable(),
                TextColumn::make('updated_at')
                    ->label('Updated At')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
            ])
            ->filters([])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([]);
    }
}
