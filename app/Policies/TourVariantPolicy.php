<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\TourVariant;
use App\Models\User;
use Filament\Support\Authorization\DenyResponse;
use Illuminate\Auth\Access\Response;

class TourVariantPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasBackofficeRole();
    }

    public function view(User $user, TourVariant $tourVariant): bool
    {
        return $user->hasBackofficeRole();
    }

    public function create(User $user): bool
    {
        return $user->hasBackofficeRole();
    }

    public function update(User $user, TourVariant $tourVariant): bool
    {
        return $user->hasBackofficeRole();
    }

    public function delete(User $user, TourVariant $tourVariant): bool|Response
    {
        if (! $user->hasBackofficeRole()) {
            return false;
        }

        if (! $tourVariant->canBeDeleted()) {
            return DenyResponse::make(
                key: 'tour_variant_cannot_be_deleted',
                message: static fn (int $failureCount, int $totalCount): string => $totalCount === 1
                    ? ($tourVariant->getDeleteBlockedReason() ?? 'Varian tour ini tidak dapat dihapus. Silakan nonaktifkan varian ini.')
                    : "{$failureCount} dari {$totalCount} varian tour tidak dapat dihapus karena sudah memiliki transaksi atau promo. Silakan nonaktifkan varian tersebut.",
            );
        }

        return true;
    }

    public function deleteAny(User $user): bool
    {
        return $user->hasBackofficeRole();
    }

    public function restore(User $user, TourVariant $tourVariant): bool
    {
        return false;
    }

    public function forceDelete(User $user, TourVariant $tourVariant): bool
    {
        return false;
    }
}
