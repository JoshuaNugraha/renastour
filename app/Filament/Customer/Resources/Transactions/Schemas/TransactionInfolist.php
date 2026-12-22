<?php

declare(strict_types=1);

namespace App\Filament\Customer\Resources\Transactions\Schemas;

use App\Filament\Schemas\InvoiceDetailSections;
use App\Models\Invoice;
use App\Services\PaymentService;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;

class TransactionInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Transaksi & Pembayaran')
                    ->icon(Heroicon::OutlinedCreditCard)
                    ->columns(3)
                    ->columnSpanFull()
                    ->schema([
                        TextEntry::make('no_form')
                            ->label('No. Invoice')
                            ->weight(FontWeight::Bold)
                            ->copyable(),
                        TextEntry::make('status')
                            ->label('Status Pembayaran')
                            ->badge(),
                        TextEntry::make('latestBill.midtrans_order_id')
                            ->label('ID Transaksi')
                            ->fontFamily(FontFamily::Mono)
                            ->copyable()
                            ->placeholder('-'),
                        TextEntry::make('payment_method_label')
                            ->label('Metode Pembayaran')
                            ->state(static fn (Invoice $record, PaymentService $paymentService): ?string => $paymentService->resolvePaymentMethodLabel($record->latestBill))
                            ->placeholder('-'),
                        TextEntry::make('invoice_datetime')
                            ->label('Tanggal Transaksi')
                            ->dateTime('d M Y H:i')
                            ->placeholder('-'),
                        TextEntry::make('latestBill.payment_date')
                            ->label('Waktu Pembayaran')
                            ->dateTime('d M Y H:i')
                            ->placeholder('-'),
                        TextEntry::make('due_date')
                            ->label('Batas Pembayaran')
                            ->date('d M Y')
                            ->placeholder('-'),
                    ]),
                ...InvoiceDetailSections::make(includeCustomerAccount: false),
            ]);
    }
}
