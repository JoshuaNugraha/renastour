<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\Gallery;
use App\Models\GalleryCategory;
use App\Models\HomeHero;
use App\Models\User;
use App\Services\SeoService;
use App\View\Composers\VisitorSettingComposer;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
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
