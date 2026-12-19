<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\TourCategory;
use App\Models\User;
use Filament\Support\Authorization\DenyResponse;
use Illuminate\Auth\Access\Response;

class TourCategoryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasBackofficeRole();
    }

    public function view(User $user, TourCategory $tourCategory): bool
    {
        return $user->hasBackofficeRole();
    }

    public function create(User $user): bool
    {
        return $user->hasBackofficeRole();
    }

    public function update(User $user, TourCategory $tourCategory): bool
    {
        return $user->hasBackofficeRole();
    }

    public function delete(User $user, TourCategory $tourCategory): bool|Response
    {
        if (! $user->hasBackofficeRole()) {
            return false;
        }

        if (! $tourCategory->canBeDeleted()) {
            return DenyResponse::make(
                key: 'category_has_tours',
                message: static fn (int $failureCount, int $totalCount): string => $totalCount === 1
                    ? ($tourCategory->getDeleteBlockedReason() ?? 'Kategori tour tidak dapat dihapus karena masih memiliki tour terkait.')
                    : "{$failureCount} dari {$totalCount} kategori tour tidak dapat dihapus karena masih memiliki tour terkait.",
            );
        }

        return true;
    }

    public function deleteAny(User $user): bool
    {
        return $user->hasBackofficeRole();
    }

    public function restore(User $user, TourCategory $tourCategory): bool
    {
        return false;
    }

    public function forceDelete(User $user, TourCategory $tourCategory): bool
    {
        return false;
    }
}
