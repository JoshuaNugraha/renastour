<?php

declare(strict_types=1);

namespace App\Filament\Customer\Resources\Transactions;

use App\Filament\Customer\Resources\Transactions\Pages\ListTransactions;
use App\Filament\Customer\Resources\Transactions\Pages\ViewTransaction;
use App\Filament\Customer\Resources\Transactions\RelationManagers\DetailsRelationManager;
use App\Filament\Customer\Resources\Transactions\Schemas\TransactionInfolist;
use App\Filament\Customer\Resources\Transactions\Tables\TransactionsTable;
use App\Models\Invoice;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class TransactionResource extends Resource
{
    protected static ?string $model = Invoice::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static string|UnitEnum|null $navigationGroup = null;

    protected static ?string $navigationLabel = 'Transaksi';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'Transaksi';

    protected static ?string $pluralModelLabel = 'Transaksi';

    protected static ?string $slug = 'transactions';

    protected static ?string $recordTitleAttribute = 'no_form';

    public static function infolist(Schema $schema): Schema
    {
        return TransactionInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return TransactionsTable::configure($table);
    }

    /**
     * @return Builder<Invoice>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('user_id', (int) (Auth::id() ?? 0))
            ->with(['tour', 'tourVariant', 'latestBill'])
            ->withCount('details');
    }

    public static function getViewAnyAuthorizationResponse(): Response
    {
        $authenticatedUser = Auth::user();

        if ($authenticatedUser === null || ! $authenticatedUser->isVerifiedCustomer()) {
            return Response::deny();
        }

        return parent::getViewAnyAuthorizationResponse();
    }

    public static function getViewAuthorizationResponse(Model $record): Response
    {
        $authenticatedUser = Auth::user();

        if (
            $authenticatedUser === null
            || ! $authenticatedUser->isVerifiedCustomer()
            || ! ($record instanceof Invoice)
            || $record->user_id !== $authenticatedUser->id
        ) {
            return Response::deny();
        }

        return parent::getViewAuthorizationResponse($record);
    }

    public static function getCreateAuthorizationResponse(): Response
    {
        return Response::deny();
    }

    public static function getEditAuthorizationResponse(Model $record): Response
    {
        return Response::deny();
    }

    public static function getDeleteAuthorizationResponse(Model $record): Response
    {
        return Response::deny();
    }

    public static function getDeleteAnyAuthorizationResponse(): Response
    {
        return Response::deny();
    }

    public static function getForceDeleteAuthorizationResponse(Model $record): Response
    {
        return Response::deny();
    }

    public static function getForceDeleteAnyAuthorizationResponse(): Response
    {
        return Response::deny();
    }

    public static function getReplicateAuthorizationResponse(Model $record): Response
    {
        return Response::deny();
    }

    public static function getRestoreAuthorizationResponse(Model $record): Response
    {
        return Response::deny();
    }

    public static function getRestoreAnyAuthorizationResponse(): Response
    {
        return Response::deny();
    }

    public static function getRelations(): array
    {
        return [
            'details' => DetailsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTransactions::route('/'),
            'view' => ViewTransaction::route('/{record}'),
        ];
    }
}
