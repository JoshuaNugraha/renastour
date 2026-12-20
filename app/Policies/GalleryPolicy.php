<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Gallery;
use App\Models\User;

class GalleryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasBackofficeRole();
    }

    public function view(User $user, Gallery $gallery): bool
    {
        return $user->hasBackofficeRole();
    }

    public function create(User $user): bool
    {
        return $user->hasBackofficeRole();
    }

    public function update(User $user, Gallery $gallery): bool
    {
        return $user->hasBackofficeRole();
    }

    public function delete(User $user, Gallery $gallery): bool
    {
        return $user->hasBackofficeRole();
    }

    public function deleteAny(User $user): bool
    {
        return $user->hasBackofficeRole();
    }

    public function restore(User $user, Gallery $gallery): bool
    {
        return false;
    }

    public function forceDelete(User $user, Gallery $gallery): bool
    {
        return false;
    }
}
