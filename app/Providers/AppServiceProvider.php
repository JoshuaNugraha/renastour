<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\User;
use App\View\Composers\VisitorSettingComposer;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::before(static function (?User $user, string $ability): ?bool {
            return $user?->isSuperAdmin() ? true : null;
        });

        View::composer('layouts.visitor', VisitorSettingComposer::class);
    }
}
