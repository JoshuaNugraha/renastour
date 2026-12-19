<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Tour;
use App\Models\User;
use Filament\Support\Authorization\DenyResponse;
use Illuminate\Auth\Access\Response;

class TourPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasBackofficeRole();
    }

    public function view(User $user, Tour $tour): bool
    {
        return $user->hasBackofficeRole();
    }

    public function create(User $user): bool
    {
        return $user->hasBackofficeRole();
    }

    public function update(User $user, Tour $tour): bool
    {
        return $user->hasBackofficeRole();
    }

    public function delete(User $user, Tour $tour): bool|Response
    {
        if (! $user->hasBackofficeRole()) {
            return false;
        }

        if (! $tour->canBeDeleted()) {
            return DenyResponse::make(
                key: 'tour_cannot_be_deleted',
                message: static fn (int $failureCount, int $totalCount): string => $totalCount === 1
                    ? ($tour->getDeleteBlockedReason() ?? 'Tour ini tidak dapat dihapus. Silakan nonaktifkan tour ini.')
                    : "{$failureCount} dari {$totalCount} tour tidak dapat dihapus karena sudah memiliki transaksi atau promo. Silakan nonaktifkan tour tersebut.",
            );
        }

        return true;
    }

    public function deleteAny(User $user): bool
    {
        return $user->hasBackofficeRole();
    }

    public function restore(User $user, Tour $tour): bool
    {
        return false;
    }

    public function forceDelete(User $user, Tour $tour): bool
    {
        return false;
    }
}
