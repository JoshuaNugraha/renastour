<?php

declare(strict_types=1);

namespace App\Filament\Customer\Resources\Transactions\Pages;

use App\Enums\InvoiceStatus;
use App\Filament\Customer\Resources\Transactions\TransactionResource;
use App\Models\Invoice;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

class ViewTransaction extends ViewRecord
{
    protected static string $resource = TransactionResource::class;

    public function getTitle(): string|Htmlable
    {
        $record = $this->getRecord();

        if ($record instanceof Invoice) {
            return "Transaksi {$record->no_form}";
        }

        return 'Detail Transaksi';
    }

    public function hasCombinedRelationManagerTabsWithContent(): bool
    {
        return true;
    }

    public function getContentTabLabel(): ?string
    {
        return 'Detail';
    }

    public function getContentTabIcon(): string|BackedEnum|Htmlable|null
    {
        return Heroicon::OutlinedDocumentText;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('continuePayment')
                ->label('Lanjutkan Pembayaran')
                ->icon(Heroicon::OutlinedCreditCard)
                ->color('warning')
                ->visible(function (): bool {
                    $record = $this->getRecord();

                    return $record instanceof Invoice
                        && $record->status === InvoiceStatus::Pending
                        && filled($record->latestBill?->midtrans_order_id);
                })
                ->url(function (): string {
                    $record = $this->getRecord();

                    return $record instanceof Invoice
                        ? route('visitor.make-payment', ['noForm' => $record->no_form])
                        : '#';
                }),
        ];
    }
}
