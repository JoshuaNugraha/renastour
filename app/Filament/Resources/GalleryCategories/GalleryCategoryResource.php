<?php

declare(strict_types=1);

namespace App\Filament\Resources\GalleryCategories;

use App\Enums\NavigationGroup;
use App\Filament\Resources\GalleryCategories\Pages\CreateGalleryCategory;
use App\Filament\Resources\GalleryCategories\Pages\EditGalleryCategory;
use App\Filament\Resources\GalleryCategories\Pages\ListGalleryCategories;
use App\Filament\Resources\GalleryCategories\Schemas\GalleryCategoryForm;
use App\Filament\Resources\GalleryCategories\Tables\GalleryCategoriesTable;
use App\Models\GalleryCategory;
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

class GalleryCategoryResource extends Resource
{
    protected static ?string $model = GalleryCategory::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Galleries;

    protected static ?string $navigationLabel = 'Gallery Categories';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'Gallery Category';

    protected static ?string $pluralModelLabel = 'Gallery Categories';

    protected static ?string $slug = 'gallery-categories';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return GalleryCategoryForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return GalleryCategoriesTable::configure($table);
    }

    /**
     * @return Builder<GalleryCategory>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['creator', 'updater', 'seo', 'media'])
            ->withCount('galleries');
    }

    public static function getDeleteAuthorizationResponse(Model $record): Response
    {
        $response = parent::getDeleteAuthorizationResponse($record);

        if ($response->denied()) {
            return $response;
        }

        if ($record instanceof GalleryCategory && ! $record->canBeDeleted()) {
            return DenyResponse::make(
                key: 'gallery_category_has_galleries',
                message: static fn (int $failureCount, int $totalCount): string => $totalCount === 1
                    ? ($record->getDeleteBlockedReason() ?? 'Kategori gallery tidak dapat dihapus karena masih memiliki foto gallery terkait.')
                    : "{$failureCount} dari {$totalCount} kategori gallery tidak dapat dihapus karena masih memiliki foto gallery terkait.",
            );
        }

        return $response;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListGalleryCategories::route('/'),
            'create' => CreateGalleryCategory::route('/create'),
            'edit' => EditGalleryCategory::route('/{record}/edit'),
        ];
    }
}
