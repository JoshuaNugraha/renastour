<?php

declare(strict_types=1);

namespace App\Providers;

use App\Auth\DomainSessionGuard;
use App\Models\Gallery;
use App\Models\GalleryCategory;
use App\Models\HomeHero;
use App\Models\Page;
use App\Models\User;
use App\Services\CompanyProfileSettingService;
use App\Services\SeoService;
use App\Services\UserService;
use App\View\Composers\VisitorSettingComposer;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use InvalidArgumentException;
use Spatie\MediaLibrary\MediaCollections\Events\MediaHasBeenAddedEvent;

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
        Auth::extend('domain-session', static function (Application $app, string $name, array $config): DomainSessionGuard {
            $userProvider = Auth::createUserProvider($config['provider'] ?? null);

            if ($userProvider === null) {
                throw new InvalidArgumentException("Authentication user provider [{$config['provider']}] is not defined.");
            }

            $guard = new DomainSessionGuard(
                $name,
                $userProvider,
                $app['session.store'],
                rehashOnLogin: (bool) $app['config']->get('hashing.rehash_on_login', true),
                timeboxDuration: (int) $app['config']->get('auth.timebox_duration', 200_000),
                hashKey: (string) $app['config']->get('app.key'),
            );

            $guard->setCookieJar($app['cookie']);
            $guard->setDispatcher($app['events']);
            $guard->setRequest($app->refresh('request', $guard, 'setRequest'));

            if (isset($config['remember'])) {
                $guard->setRememberDuration($config['remember']);
            }

            return $guard;
        });

        Password::defaults(static function (): Password {
            return Password::min(UserService::PASSWORD_MIN_LENGTH)
                ->max(UserService::PASSWORD_MAX_LENGTH)
                ->mixedCase()
                ->numbers();
        });

        Gate::before(static function (?User $user, string $ability): ?bool {
            return $user?->isSuperAdmin() ? true : null;
        });

        Event::listen(MediaHasBeenAddedEvent::class, static function (MediaHasBeenAddedEvent $event): void {
            $mediaModel = $event->media->model;

            if ($mediaModel instanceof HomeHero && $event->media->collection_name === HomeHero::MEDIA_COLLECTION) {
                $altText = $mediaModel->getImageAlt();

                if ($event->media->name !== $altText || $event->media->getCustomProperty('alt') !== $altText) {
                    $event->media->name = $altText;
                    $event->media->setCustomProperty('alt', $altText);
                    $event->media->saveQuietly();
                }

                app(SeoService::class)->syncAutomaticForHomeHero($mediaModel);
            }

            if ($mediaModel instanceof Page && $event->media->collection_name === Page::COMPANY_PROFILE_STORY_IMAGE_COLLECTION) {
                $altText = app(CompanyProfileSettingService::class)->resolveStoryImageAlt($mediaModel, null, $event->media);

                if ($event->media->name !== $altText || $event->media->getCustomProperty('alt') !== $altText) {
                    $event->media->name = $altText;
                    $event->media->setCustomProperty('alt', $altText);
                    $event->media->saveQuietly();
                }
            }

            if ($mediaModel instanceof GalleryCategory && $event->media->collection_name === GalleryCategory::COVER_IMAGE_MEDIA_COLLECTION) {
                $altText = $mediaModel->getSeoImageAlt();

                if ($event->media->name !== $altText || $event->media->getCustomProperty('alt') !== $altText) {
                    $event->media->name = $altText;
                    $event->media->setCustomProperty('alt', $altText);
                    $event->media->saveQuietly();
                }

                app(SeoService::class)->syncAutomaticForGalleryCategory($mediaModel);
            }

            if (
                $mediaModel instanceof Gallery
                && in_array($event->media->collection_name, [Gallery::MEDIA_COLLECTION, Gallery::VIDEO_MEDIA_COLLECTION], true)
            ) {
                $altText = $mediaModel->getImageAlt();

                if ($event->media->name !== $altText || $event->media->getCustomProperty('alt') !== $altText) {
                    $event->media->name = $altText;
                    $event->media->setCustomProperty('alt', $altText);
                    $event->media->saveQuietly();
                }

                $seoService = app(SeoService::class);
                $seoService->syncAutomaticForGallery($mediaModel);

                $category = $mediaModel->category()->with('media')->first();
                if ($category !== null && $category->getCoverImageMedia() === null) {
                    $seoService->syncAutomaticForGalleryCategory($category);
                }
            }
        });

        View::composer('layouts.visitor', VisitorSettingComposer::class);
    }
}
