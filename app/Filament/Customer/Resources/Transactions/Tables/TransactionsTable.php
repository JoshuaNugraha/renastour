<?php

declare(strict_types=1);

namespace App\Filament\Customer\Resources\Transactions\Tables;

use App\Enums\InvoiceStatus;
use App\Filament\Customer\Resources\Transactions\TransactionResource;
use App\Models\Invoice;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\RecordActionsPosition;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class TransactionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('invoice_datetime', 'desc')
            ->recordUrl(static fn (Invoice $record): string => TransactionResource::getUrl('view', ['record' => $record]))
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
                TextColumn::make('total_amount')
                    ->label('Total Tagihan')
                    ->money(currency: 'IDR', locale: 'id', decimalPlaces: 0)
                    ->sortable(),
                TextColumn::make('status')
                    ->label('Status Pembayaran')
                    ->badge()
                    ->sortable(),
                TextColumn::make('due_date')
                    ->label('Batas Bayar')
                    ->date('d M Y')
                    ->placeholder('-')
                    ->sortable()
                    ->toggleable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status Pembayaran')
                    ->options(InvoiceStatus::class),
            ])
            ->recordActionsColumnLabel('Action')
            ->recordActions([
                ViewAction::make()
                    ->label('Lihat'),
                Action::make('continuePayment')
                    ->label('Bayar')
                    ->icon(Heroicon::OutlinedCreditCard)
                    ->color('warning')
                    ->visible(static fn (Invoice $record): bool => $record->status === InvoiceStatus::Pending
                        && filled($record->latestBill?->midtrans_order_id))
                    ->url(static fn (Invoice $record): string => route('visitor.make-payment', ['noForm' => $record->no_form])),
            ], position: RecordActionsPosition::AfterColumns)
            ->toolbarActions([])
            ->emptyStateHeading('Belum ada transaksi')
            ->emptyStateDescription('Daftar pesanan dan transaksi paket tour Anda akan muncul di sini.');
    }
}
