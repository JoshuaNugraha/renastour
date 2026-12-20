<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use Filament\Facades\Filament;
use Filament\Support\Components\Attributes\Unexposed;
use Filament\Widgets\Widget;

class ChangePasswordWidget extends Widget
{
    protected static ?int $sort = -2;

    protected static ?bool $isLazyLoaded = false;

    /**
     * @var view-string
     */
    protected string $view = 'filament.widgets.change-password-widget';

    #[Unexposed]
    public static function canView(): bool
    {
        return Filament::auth()->check() && Filament::hasProfile();
    }

    #[Unexposed]
    public function getProfileUrl(): ?string
    {
        return Filament::getProfileUrl();
    }
}
