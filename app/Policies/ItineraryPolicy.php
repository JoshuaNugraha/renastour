<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Itinerary;
use App\Models\User;

class ItineraryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasBackofficeRole();
    }

    public function view(User $user, Itinerary $itinerary): bool
    {
        return $user->hasBackofficeRole();
    }

    public function create(User $user): bool
    {
        return $user->hasBackofficeRole();
    }

    public function update(User $user, Itinerary $itinerary): bool
    {
        return $user->hasBackofficeRole();
    }

    public function delete(User $user, Itinerary $itinerary): bool
    {
        return $user->hasBackofficeRole();
    }

    public function deleteAny(User $user): bool
    {
        return $user->hasBackofficeRole();
    }

    public function restore(User $user, Itinerary $itinerary): bool
    {
        return false;
    }

    public function forceDelete(User $user, Itinerary $itinerary): bool
    {
        return false;
    }
}
