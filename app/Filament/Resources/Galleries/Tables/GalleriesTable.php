<?php

declare(strict_types=1);

namespace App\Filament\Resources\Galleries\Tables;

use App\Enums\GalleryMediaType;
use App\Filament\Resources\Galleries\GalleryResource;
use App\Models\Gallery;
use App\Services\GalleryService;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\SpatieMediaLibraryImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\RecordActionsPosition;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class GalleriesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('sequence')
            ->columns([
                SpatieMediaLibraryImageColumn::make('image')
                    ->label('Preview')
                    ->collection(Gallery::MEDIA_COLLECTION)
                    ->square()
                    ->imageSize(52),
                TextColumn::make('sequence')
                    ->label('Urutan')
                    ->numeric()
                    ->badge()
                    ->color('gray')
                    ->sortable(),
                TextColumn::make('media_type')
                    ->label('Tipe')
                    ->badge()
                    ->icon(static fn (GalleryMediaType $state): Heroicon => $state === GalleryMediaType::Video ? Heroicon::OutlinedFilm : Heroicon::OutlinedPhoto)
                    ->color(static fn (GalleryMediaType $state): string => $state === GalleryMediaType::Video ? 'warning' : 'primary')
                    ->sortable(),
                TextColumn::make('title')
                    ->label('Judul')
                    ->searchable()
                    ->sortable()
                    ->wrap(),
                TextColumn::make('category.name')
                    ->label('Kategori')
                    ->badge()
                    ->color('info')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('alt')
                    ->label('Alt Text (SEO)')
                    ->limit(40)
                    ->searchable()
                    ->toggleable(),
                IconColumn::make('is_wide')
                    ->label('Wide')
                    ->boolean()
                    ->toggleable(),
                TextColumn::make('is_active')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(static fn (bool $state): string => $state ? 'Aktif' : 'Nonaktif')
                    ->color(static fn (bool $state): string => $state ? 'success' : 'gray')
                    ->sortable(),
                TextColumn::make('creator.name')
                    ->label('Created By')
                    ->placeholder('System')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updater.name')
                    ->label('Updated By')
                    ->placeholder('System')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->label('Updated At')
                    ->dateTime('d M Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('category_id')
                    ->label('Kategori')
                    ->relationship('category', 'name')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('media_type')
                    ->label('Tipe Media')
                    ->options(GalleryMediaType::class),
                TernaryFilter::make('is_active')
                    ->label('Status')
                    ->trueLabel('Aktif')
                    ->falseLabel('Nonaktif')
                    ->placeholder('Semua'),
                TernaryFilter::make('is_wide')
                    ->label('Tampilan Wide')
                    ->trueLabel('Wide (2 Kolom)')
                    ->falseLabel('Normal (1 Kolom)')
                    ->placeholder('Semua'),
            ])
            ->recordActionsColumnLabel('Action')
            ->recordActions([
                EditAction::make(),
                Action::make('deactivate')
                    ->label('Nonaktifkan')
                    ->icon(Heroicon::OutlinedPauseCircle)
                    ->color('warning')
                    ->requiresConfirmation()
                    ->modalHeading('Nonaktifkan Foto Gallery')
                    ->modalDescription(static fn (Gallery $record): string => "Foto \"{$record->title}\" akan disembunyikan dari halaman Gallery pengunjung.")
                    ->authorize(static fn (Gallery $record): bool => GalleryResource::canEdit($record))
                    ->visible(static fn (Gallery $record): bool => $record->is_active)
                    ->action(static function (Gallery $record, GalleryService $galleryService): void {
                        $galleryService->setActiveStatus($record, false);

                        Notification::make()
                            ->success()
                            ->title('Foto gallery berhasil dinonaktifkan')
                            ->send();
                    }),
                Action::make('activate')
                    ->label('Aktifkan')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Aktifkan Foto Gallery')
                    ->modalDescription(static fn (Gallery $record): string => "Foto \"{$record->title}\" akan ditampilkan kembali pada halaman Gallery pengunjung.")
                    ->authorize(static fn (Gallery $record): bool => GalleryResource::canEdit($record))
                    ->visible(static fn (Gallery $record): bool => ! $record->is_active)
                    ->action(static function (Gallery $record, GalleryService $galleryService): void {
                        $galleryService->setActiveStatus($record, true);

                        Notification::make()
                            ->success()
                            ->title('Foto gallery berhasil diaktifkan')
                            ->send();
                    }),
                DeleteAction::make()
                    ->using(static fn (Gallery $record, GalleryService $galleryService): bool => $galleryService->delete($record)),
            ], position: RecordActionsPosition::AfterColumns)
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->authorizeIndividualRecords(),
                ]),
            ]);
    }
}
