<?php

declare(strict_types=1);

namespace App\Filament\Resources\TourCategories;

use App\Enums\NavigationGroup;
use App\Filament\Resources\TourCategories\Pages\CreateTourCategory;
use App\Filament\Resources\TourCategories\Pages\EditTourCategory;
use App\Filament\Resources\TourCategories\Pages\ListTourCategories;
use App\Filament\Resources\TourCategories\Schemas\TourCategoryForm;
use App\Filament\Resources\TourCategories\Tables\TourCategoriesTable;
use App\Models\TourCategory;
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

class TourCategoryResource extends Resource
{
    protected static ?string $model = TourCategory::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Tours;

    protected static ?string $navigationLabel = 'Tour Categories';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'Tour Category';

    protected static ?string $pluralModelLabel = 'Tour Categories';

    protected static ?string $slug = 'tour-categories';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return TourCategoryForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return TourCategoriesTable::configure($table);
    }

    /**
     * @return Builder<TourCategory>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['creator', 'updater', 'seo', 'media'])
            ->withCount('tours');
    }

    public static function getDeleteAuthorizationResponse(Model $record): Response
    {
        $response = parent::getDeleteAuthorizationResponse($record);

        if ($response->denied()) {
            return $response;
        }

        if ($record instanceof TourCategory && ! $record->canBeDeleted()) {
            return DenyResponse::make(
                key: 'category_has_tours',
                message: static fn (int $failureCount, int $totalCount): string => $totalCount === 1
                    ? ($record->getDeleteBlockedReason() ?? 'Kategori tour tidak dapat dihapus karena masih memiliki tour terkait.')
                    : "{$failureCount} dari {$totalCount} kategori tour tidak dapat dihapus karena masih memiliki tour terkait.",
            );
        }

        return $response;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTourCategories::route('/'),
            'create' => CreateTourCategory::route('/create'),
            'edit' => EditTourCategory::route('/{record}/edit'),
        ];
    }
}
