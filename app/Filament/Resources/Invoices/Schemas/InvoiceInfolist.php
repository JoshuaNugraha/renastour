<?php

declare(strict_types=1);

namespace App\Filament\Resources\Invoices\Schemas;

use App\Exceptions\MidtransException;
use App\Filament\Schemas\InvoiceDetailSections;
use App\Models\Invoice;
use App\Services\PaymentService;
use Filament\Actions\Action;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Enums\Size;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Livewire\Component;

class InvoiceInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Pembayaran & Midtrans')
                    ->icon(Heroicon::OutlinedCreditCard)
                    ->columns(3)
                    ->columnSpanFull()
                    ->schema([
                        TextEntry::make('no_form')
                            ->label('No. Invoice')
                            ->weight(FontWeight::Bold)
                            ->copyable(),
                        TextEntry::make('status')
                            ->label('Status Bayar')
                            ->badge()
                            ->extraEntryWrapperAttributes(['class' => 'rt-inline-status-affix'])
                            ->suffixAction(
                                Action::make('refreshMidtransStatus')
                                    ->label('Refresh')
                                    ->tooltip('Cek status pembayaran terbaru di Midtrans')
                                    ->icon(Heroicon::OutlinedArrowPath)
                                    ->color('primary')
                                    ->outlined()
                                    ->size(Size::ExtraSmall)
                                    ->button()
                                    ->authorize(static fn (Invoice $record): bool => Auth::user()?->can('refreshPaymentStatus', $record) ?? false)
                                    ->action(static function (Invoice $record, PaymentService $paymentService, Component $livewire): void {
                                        try {
                                            $syncResult = $paymentService->syncInvoiceStatusForAdmin($record);

                                            if ($livewire instanceof ViewRecord) {
                                                $livewire->getRecord()
                                                    ->refresh()
                                                    ->load(['user', 'tour', 'tourVariant', 'latestBill']);
                                            } else {
                                                $record->refresh()->load('latestBill');
                                            }

                                            $notification = Notification::make()
                                                ->title($syncResult['synced'] ? 'Status Pembayaran Diperbarui' : 'Status Pembayaran Dicek')
                                                ->body($syncResult['message']);

                                            if ($syncResult['synced']) {
                                                $notification->success();
                                            } else {
                                                $notification->warning();
                                            }

                                            $notification->send();
                                        } catch (MidtransException $exception) {
                                            Log::warning('Admin failed to refresh Midtrans payment status.', [
                                                'invoice_id' => $record->id,
                                                'no_form' => $record->no_form,
                                                'message' => $exception->getMessage(),
                                            ]);

                                            Notification::make()
                                                ->danger()
                                                ->title('Gagal Mengecek Pembayaran Midtrans')
                                                ->body($exception->getMessage())
                                                ->send();
                                        }
                                    }),
                            ),
                        TextEntry::make('latestBill.midtrans_transaction_id')
                            ->label('Nomor Transaksi Midtrans')
                            ->fontFamily(FontFamily::Mono)
                            ->copyable()
                            ->placeholder('Belum tersedia'),
                        TextEntry::make('latestBill.midtrans_order_id')
                            ->label('Order ID Midtrans')
                            ->fontFamily(FontFamily::Mono)
                            ->copyable()
                            ->placeholder('-'),
                        TextEntry::make('latestBill.midtrans_transaction_status')
                            ->label('Status Transaksi Midtrans')
                            ->badge()
                            ->placeholder('-'),
                        TextEntry::make('payment_method_label')
                            ->label('Metode Pembayaran')
                            ->state(static fn (Invoice $record, PaymentService $paymentService): ?string => $paymentService->resolvePaymentMethodLabel($record->latestBill))
                            ->placeholder('-'),
                        TextEntry::make('invoice_datetime')
                            ->label('Tanggal Invoice')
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
                ...InvoiceDetailSections::make(includeCustomerAccount: true),
            ]);
    }
}
