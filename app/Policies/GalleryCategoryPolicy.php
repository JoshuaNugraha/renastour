<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\GalleryCategory;
use App\Models\User;
use Filament\Support\Authorization\DenyResponse;
use Illuminate\Auth\Access\Response;

class GalleryCategoryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasBackofficeRole();
    }

    public function view(User $user, GalleryCategory $galleryCategory): bool
    {
        return $user->hasBackofficeRole();
    }

    public function create(User $user): bool
    {
        return $user->hasBackofficeRole();
    }

    public function update(User $user, GalleryCategory $galleryCategory): bool
    {
        return $user->hasBackofficeRole();
    }

    public function delete(User $user, GalleryCategory $galleryCategory): bool|Response
    {
        if (! $user->hasBackofficeRole()) {
            return false;
        }

        if (! $galleryCategory->canBeDeleted()) {
            return DenyResponse::make(
                key: 'gallery_category_has_galleries',
                message: static fn (int $failureCount, int $totalCount): string => $totalCount === 1
                    ? ($galleryCategory->getDeleteBlockedReason() ?? 'Kategori gallery tidak dapat dihapus karena masih memiliki foto gallery terkait.')
                    : "{$failureCount} dari {$totalCount} kategori gallery tidak dapat dihapus karena masih memiliki foto gallery terkait.",
            );
        }

        return true;
    }

    public function deleteAny(User $user): bool
    {
        return $user->hasBackofficeRole();
    }

    public function restore(User $user, GalleryCategory $galleryCategory): bool
    {
        return false;
    }

    public function forceDelete(User $user, GalleryCategory $galleryCategory): bool
    {
        return false;
    }
}
