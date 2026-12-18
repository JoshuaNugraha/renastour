<?php

declare(strict_types=1);

namespace App\Filament\Resources\Settings;

use App\Enums\NavigationGroup;
use App\Filament\Resources\Settings\Pages\EditSetting;
use App\Filament\Resources\Settings\Pages\ListSettings;
use App\Filament\Resources\Settings\Schemas\SettingForm;
use App\Filament\Resources\Settings\Tables\SettingsTable;
use App\Models\Page;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class SettingResource extends Resource
{
    protected static ?string $model = Page::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Settings;

    protected static ?string $navigationLabel = 'Setting List';

    protected static ?string $modelLabel = 'Setting';

    protected static ?string $pluralModelLabel = 'Setting List';

    protected static ?string $slug = 'settings';

    public static function form(Schema $schema): Schema
    {
        return SettingForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SettingsTable::configure($table);
    }

    /**
     * @return Builder<Page>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['creator', 'updater']);
    }

    public static function getRecordTitle(?Model $record): string
    {
        if ($record instanceof Page) {
            return $record->page->getLabel();
        }

        return 'Setting';
    }

    public static function getCreateAuthorizationResponse(): Response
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

    public static function getPages(): array
    {
        return [
            'index' => ListSettings::route('/'),
            'edit' => EditSetting::route('/{record}/edit'),
        ];
    }
}
