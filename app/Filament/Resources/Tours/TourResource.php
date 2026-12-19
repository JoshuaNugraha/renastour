<?php

declare(strict_types=1);

namespace App\Filament\Resources\Tours;

use App\Enums\NavigationGroup;
use App\Filament\Resources\Tours\Pages\CreateTour;
use App\Filament\Resources\Tours\Pages\EditTour;
use App\Filament\Resources\Tours\Pages\ListTours;
use App\Filament\Resources\Tours\RelationManagers\ItinerariesRelationManager;
use App\Filament\Resources\Tours\RelationManagers\VariantsRelationManager;
use App\Filament\Resources\Tours\Schemas\TourForm;
use App\Filament\Resources\Tours\Tables\ToursTable;
use App\Models\Tour;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Authorization\DenyResponse;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class TourResource extends Resource
{
    protected static ?string $model = Tour::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGlobeAsiaAustralia;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Tours;

    protected static ?string $navigationLabel = 'Tour List';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'Tour';

    protected static ?string $pluralModelLabel = 'Tour List';

    protected static ?string $slug = 'tour-list';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return TourForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ToursTable::configure($table);
    }

    /**
     * @return Builder<Tour>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['category', 'creator', 'updater', 'seo', 'primaryPhoto.media', 'photos.media'])
            ->withCount(['variants', 'itineraries'])
            ->withUsageCounts();
    }

    public static function getDeleteAuthorizationResponse(Model $record): Response
    {
        $response = parent::getDeleteAuthorizationResponse($record);

        if ($response->denied()) {
            return $response;
        }

        if ($record instanceof Tour && ! $record->canBeDeleted()) {
            return DenyResponse::make(
                key: 'tour_cannot_be_deleted',
                message: static fn (int $failureCount, int $totalCount): string => $totalCount === 1
                    ? ($record->getDeleteBlockedReason() ?? 'Tour ini tidak dapat dihapus. Silakan nonaktifkan tour ini.')
                    : "{$failureCount} dari {$totalCount} tour tidak dapat dihapus karena sudah memiliki transaksi atau promo. Silakan nonaktifkan tour tersebut.",
            );
        }

        return $response;
    }

    public static function getRelations(): array
    {
        return [
            'variants' => VariantsRelationManager::class,
            'itineraries' => ItinerariesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTours::route('/'),
            'create' => CreateTour::route('/create'),
            'edit' => EditTour::route('/{record}/edit'),
        ];
    }
}
