<?php

declare(strict_types=1);

namespace App\Filament\Resources\GalleryCategories\Tables;

use App\Models\GalleryCategory;
use App\Services\GalleryCategoryService;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\SpatieMediaLibraryImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class GalleryCategoriesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('sequence')
            ->columns([
                SpatieMediaLibraryImageColumn::make('cover_image')
                    ->label('Sampul')
                    ->collection(GalleryCategory::COVER_IMAGE_MEDIA_COLLECTION)
                    ->square()
                    ->imageSize(44)
                    ->toggleable(),
                TextColumn::make('sequence')
                    ->label('Urutan')
                    ->numeric()
                    ->badge()
                    ->color('gray')
                    ->sortable(),
                TextColumn::make('name')
                    ->label('Nama Kategori')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('slug')
                    ->label('Slug')
                    ->badge()
                    ->color('gray')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('galleries_count')
                    ->label('Jumlah Foto')
                    ->numeric()
                    ->badge()
                    ->color(static fn (int $state): string => $state > 0 ? 'primary' : 'gray')
                    ->sortable(),
                TextColumn::make('creator.name')
                    ->label('Created By')
                    ->placeholder('System')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updater.name')
                    ->label('Updated By')
                    ->placeholder('System')
                    ->toggleable(),
                TextColumn::make('updated_at')
                    ->label('Updated At')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
            ])
            ->filters([])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->using(static fn (GalleryCategory $record, GalleryCategoryService $galleryCategoryService): bool => $galleryCategoryService->delete($record))
                    ->failureNotificationTitle('Kategori gallery tidak dapat dihapus karena masih memiliki foto gallery terkait.'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->authorizeIndividualRecords(),
                ]),
            ]);
    }
}
