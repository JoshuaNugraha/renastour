<?php

declare(strict_types=1);

namespace App\Filament\Schemas;

use App\Models\Invoice;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;

class InvoiceDetailSections
{
    /**
     * Build the reusable booker, tour, and billing breakdown infolist sections for an invoice.
     *
     * @return list<Section>
     */
    public static function make(bool $includeCustomerAccount = false): array
    {
        $bookingEntries = [
            TextEntry::make('booker_name')
                ->label('Nama Pemesan')
                ->state(static fn (Invoice $record): string => filled($record->booker_name)
                    ? (string) $record->booker_name
                    : (string) ($record->user?->name ?? '-')),
            TextEntry::make('booker_email')
                ->label('Email Pemesan')
                ->state(static fn (Invoice $record): ?string => filled($record->booker_email)
                    ? (string) $record->booker_email
                    : $record->user?->email)
                ->copyable()
                ->placeholder('-'),
            TextEntry::make('booker_phone')
                ->label('No. Telepon Pemesan')
                ->copyable()
                ->placeholder('-'),
        ];

        if ($includeCustomerAccount) {
            $bookingEntries[] = TextEntry::make('customer_account')
                ->label('Akun Customer')
                ->state(static function (Invoice $record): ?string {
                    if ($record->user === null) {
                        return null;
                    }

                    return "{$record->user->name} ({$record->user->email})";
                })
                ->placeholder('-');
        }

        $bookingEntries[] = TextEntry::make('tour.name')
            ->label('Paket Tour')
            ->weight(FontWeight::SemiBold)
            ->placeholder('-');

        $bookingEntries[] = TextEntry::make('tour.code')
            ->label('Kode Tour')
            ->badge()
            ->color('gray')
            ->placeholder('-');

        $bookingEntries[] = TextEntry::make('tourVariant.code')
            ->label('Varian Keberangkatan')
            ->badge()
            ->color('info')
            ->placeholder('Tanpa Varian');

        $bookingEntries[] = TextEntry::make('departure_schedule')
            ->label('Jadwal Keberangkatan')
            ->state(static function (Invoice $record): ?string {
                $dateFrom = $record->tourVariant?->date_from ?? $record->tour?->date_from;
                $dateTo = $record->tourVariant?->date_to ?? $record->tour?->date_to;

                if ($dateFrom === null && $dateTo === null) {
                    return null;
                }

                $dateFromLabel = $dateFrom?->format('d M Y') ?? '?';
                $dateToLabel = $dateTo?->format('d M Y');

                return $dateToLabel !== null ? "{$dateFromLabel} – {$dateToLabel}" : $dateFromLabel;
            })
            ->placeholder('-');

        $bookingEntries[] = TextEntry::make('note')
            ->label('Catatan Pemesan')
            ->placeholder('-')
            ->columnSpanFull();

        return [
            Section::make('Informasi Pemesan & Paket Tour')
                ->icon(Heroicon::OutlinedGlobeAsiaAustralia)
                ->columns(2)
                ->columnSpanFull()
                ->schema($bookingEntries),
            Section::make('Rincian Tagihan')
                ->icon(Heroicon::OutlinedBanknotes)
                ->columns(3)
                ->columnSpanFull()
                ->schema([
                    TextEntry::make('adult_pricing_summary')
                        ->label('Peserta Dewasa')
                        ->state(static fn (Invoice $record): string => "{$record->total_adult} × Rp ".number_format((float) $record->price_adult, 0, ',', '.')),
                    TextEntry::make('child_pricing_summary')
                        ->label('Peserta Anak')
                        ->state(static fn (Invoice $record): string => "{$record->total_child} × Rp ".number_format((float) $record->price_child, 0, ',', '.')),
                    TextEntry::make('subtotal_amount')
                        ->label('Subtotal')
                        ->money(currency: 'IDR', locale: 'id', decimalPlaces: 0),
                    TextEntry::make('total_discount')
                        ->label('Total Diskon')
                        ->money(currency: 'IDR', locale: 'id', decimalPlaces: 0),
                    TextEntry::make('total_tax')
                        ->label('Pajak')
                        ->money(currency: 'IDR', locale: 'id', decimalPlaces: 0),
                    TextEntry::make('total_amount')
                        ->label('Total Tagihan')
                        ->money(currency: 'IDR', locale: 'id', decimalPlaces: 0)
                        ->weight(FontWeight::Bold),
                    TextEntry::make('payment_amount')
                        ->label('Total Terbayar')
                        ->money(currency: 'IDR', locale: 'id', decimalPlaces: 0)
                        ->color('success')
                        ->weight(FontWeight::SemiBold),
                    TextEntry::make('outstanding_amount')
                        ->label('Sisa Tagihan')
                        ->money(currency: 'IDR', locale: 'id', decimalPlaces: 0)
                        ->color(static fn (Invoice $record): string => (float) $record->outstanding_amount > 0 ? 'warning' : 'gray'),
                    TextEntry::make('return_amount')
                        ->label('Dana Dikembalikan')
                        ->money(currency: 'IDR', locale: 'id', decimalPlaces: 0)
                        ->color('info')
                        ->visible(static fn (Invoice $record): bool => (float) $record->return_amount > 0),
                ]),
        ];
    }
}
