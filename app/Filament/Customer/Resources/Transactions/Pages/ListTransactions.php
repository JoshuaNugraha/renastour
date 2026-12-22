<?php

declare(strict_types=1);

namespace App\Filament\Customer\Resources\Transactions\Pages;

use App\Filament\Customer\Resources\Transactions\TransactionResource;
use Filament\Resources\Pages\ListRecords;

class ListTransactions extends ListRecords
{
    protected static string $resource = TransactionResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
