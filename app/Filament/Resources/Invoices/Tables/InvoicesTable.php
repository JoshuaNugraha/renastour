<?php

declare(strict_types=1);

namespace App\Filament\Resources\Invoices\Tables;

use App\Enums\InvoiceStatus;
use App\Filament\Resources\Invoices\InvoiceResource;
use App\Models\Invoice;
use Filament\Actions\ViewAction;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\RecordActionsPosition;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class InvoicesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('invoice_datetime', 'desc')
            ->recordUrl(static fn (Invoice $record): string => InvoiceResource::getUrl('view', ['record' => $record]))
            ->columns([
                TextColumn::make('no_form')
                    ->label('No. Invoice')
                    ->weight(FontWeight::SemiBold)
                    ->copyable()
                    ->searchable()
                    ->sortable(),
                TextColumn::make('invoice_datetime')
                    ->label('Tanggal')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
                TextColumn::make('booker_name')
                    ->label('Pemesan')
                    ->state(static fn (Invoice $record): string => filled($record->booker_name)
                        ? (string) $record->booker_name
                        : (string) ($record->user?->name ?? '-'))
                    ->description(static fn (Invoice $record): ?string => filled($record->booker_email)
                        ? (string) $record->booker_email
                        : $record->user?->email)
                    ->searchable(['booker_name', 'booker_email', 'booker_phone']),
                TextColumn::make('tour.name')
                    ->label('Paket Tour')
                    ->description(static fn (Invoice $record): ?string => $record->tourVariant?->code)
                    ->searchable()
                    ->wrap(),
                TextColumn::make('details_count')
                    ->label('Peserta')
                    ->numeric()
                    ->badge()
                    ->color('info')
                    ->description(static fn (Invoice $record): string => "{$record->total_adult} Dewasa, {$record->total_child} Anak")
                    ->sortable(),
                TextColumn::make('latestBill.midtrans_order_id')
                    ->label('Order ID Midtrans')
                    ->fontFamily(FontFamily::Mono)
                    ->placeholder('-')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('latestBill.midtrans_transaction_id')
                    ->label('No. Transaksi Midtrans')
                    ->fontFamily(FontFamily::Mono)
                    ->placeholder('-')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('total_amount')
                    ->label('Total Tagihan')
                    ->money(currency: 'IDR', locale: 'id', decimalPlaces: 0)
                    ->sortable(),
                TextColumn::make('status')
                    ->label('Status Bayar')
                    ->badge()
                    ->sortable(),
                TextColumn::make('due_date')
                    ->label('Jatuh Tempo')
                    ->date('d M Y')
                    ->placeholder('-')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status Bayar')
                    ->options(InvoiceStatus::class),
                SelectFilter::make('tour_id')
                    ->label('Paket Tour')
                    ->relationship('tour', 'name')
                    ->searchable()
                    ->preload(),
            ])
            ->recordActionsColumnLabel('Action')
            ->recordActions([
                ViewAction::make()
                    ->label('Lihat'),
            ], position: RecordActionsPosition::AfterColumns)
            ->toolbarActions([]);
    }
}
