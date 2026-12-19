<?php

declare(strict_types=1);

namespace App\Filament\Resources\Tours\Pages;

use App\Filament\Resources\Tours\TourResource;
use App\Models\Tour;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;

class ListTours extends ListRecords
{
    protected static string $resource = TourResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }

    /**
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        return [
            'active' => Tab::make('Tour Aktif')
                ->icon(Heroicon::OutlinedCheckCircle)
                ->badge(static fn (): int => Tour::query()->active()->count())
                ->badgeColor('success')
                ->modifyQueryUsing(static fn (Builder $query): Builder => $query->where('is_active', true))
                ->excludeQueryWhenResolvingRecord(),
            'inactive' => Tab::make('Tour Nonaktif')
                ->icon(Heroicon::OutlinedPauseCircle)
                ->badge(static fn (): int => Tour::query()->inactive()->count())
                ->badgeColor('gray')
                ->modifyQueryUsing(static fn (Builder $query): Builder => $query->where('is_active', false))
                ->excludeQueryWhenResolvingRecord(),
        ];
    }

    public function getDefaultActiveTab(): string|int|null
    {
        return 'active';
    }
}
