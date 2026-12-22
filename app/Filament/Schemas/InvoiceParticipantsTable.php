<?php

declare(strict_types=1);

namespace App\Filament\Schemas;

use App\Enums\Gender;
use App\Enums\PassengerType;
use App\Models\InvoiceDetail;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Carbon;
use Throwable;

class InvoiceParticipantsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('passenger_name')
            ->defaultSort('id')
            ->columns([
                TextColumn::make('row_number')
                    ->label('No')
                    ->rowIndex(),
                TextColumn::make('passenger_name')
                    ->label('Nama Peserta')
                    ->weight(FontWeight::Medium)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('passenger_type')
                    ->label('Tipe')
                    ->badge()
                    ->sortable(),
                TextColumn::make('passenger_gender')
                    ->label('Jenis Kelamin')
                    ->state(static function (InvoiceDetail $record): ?string {
                        $rawGender = is_array($record->passenger_info)
                            ? ($record->passenger_info['gender'] ?? null)
                            : null;

                        if (! is_string($rawGender) || trim($rawGender) === '') {
                            return null;
                        }

                        $gender = Gender::tryFrom(strtoupper(trim($rawGender)));

                        return $gender?->getLabel('id') ?? $rawGender;
                    })
                    ->placeholder('-'),
                TextColumn::make('passenger_birth_date')
                    ->label('Tanggal Lahir')
                    ->state(static function (InvoiceDetail $record): ?string {
                        $rawBirthDate = is_array($record->passenger_info)
                            ? ($record->passenger_info['birth_date'] ?? null)
                            : null;

                        if (! is_string($rawBirthDate) || trim($rawBirthDate) === '') {
                            return null;
                        }

                        try {
                            return Carbon::parse($rawBirthDate)->translatedFormat('d M Y');
                        } catch (Throwable) {
                            return $rawBirthDate;
                        }
                    })
                    ->placeholder('-'),
                TextColumn::make('passenger_email')
                    ->label('Email')
                    ->state(static fn (InvoiceDetail $record): ?string => is_array($record->passenger_info) && is_string($record->passenger_info['email'] ?? null) && trim($record->passenger_info['email']) !== ''
                        ? trim($record->passenger_info['email'])
                        : null)
                    ->placeholder('-'),
                TextColumn::make('passenger_phone')
                    ->label('No. Telepon')
                    ->state(static fn (InvoiceDetail $record): ?string => is_array($record->passenger_info) && is_string($record->passenger_info['phone'] ?? null) && trim($record->passenger_info['phone']) !== ''
                        ? trim($record->passenger_info['phone'])
                        : null)
                    ->placeholder('-'),
            ])
            ->filters([
                SelectFilter::make('passenger_type')
                    ->label('Tipe Peserta')
                    ->options(PassengerType::class),
            ])
            ->headerActions([])
            ->recordActions([])
            ->toolbarActions([])
            ->emptyStateHeading('Belum ada data peserta')
            ->emptyStateDescription('Data peserta untuk transaksi ini belum tersedia.');
    }
}
