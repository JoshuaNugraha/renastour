<?php

declare(strict_types=1);

namespace App\Filament\Customer\Resources\Transactions\RelationManagers;

use App\Filament\Schemas\InvoiceParticipantsTable;
use App\Models\Invoice;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class DetailsRelationManager extends RelationManager
{
    protected static string $relationship = 'details';

    protected static ?string $title = 'Daftar Peserta';

    protected static ?string $modelLabel = 'Peserta';

    protected static ?string $pluralModelLabel = 'Peserta';

    public function isReadOnly(): bool
    {
        return true;
    }

    public static function getTabComponent(Model $ownerRecord, string $pageClass): Tab
    {
        $count = $ownerRecord instanceof Invoice
            ? ($ownerRecord->details_count ?? $ownerRecord->details()->count())
            : 0;

        return Tab::make('Peserta')
            ->icon(Heroicon::OutlinedUsers)
            ->badge($count > 0 ? (string) $count : null)
            ->badgeColor('info');
    }

    public function table(Table $table): Table
    {
        return InvoiceParticipantsTable::configure($table);
    }
}
