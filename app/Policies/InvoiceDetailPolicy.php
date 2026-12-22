<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\InvoiceDetail;
use App\Models\User;

class InvoiceDetailPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasBackofficeRole() || $user->isVerifiedCustomer();
    }

    public function view(User $user, InvoiceDetail $invoiceDetail): bool
    {
        if ($user->hasBackofficeRole()) {
            return true;
        }

        return $user->isVerifiedCustomer() && $invoiceDetail->invoice?->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, InvoiceDetail $invoiceDetail): bool
    {
        return false;
    }

    public function delete(User $user, InvoiceDetail $invoiceDetail): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function restore(User $user, InvoiceDetail $invoiceDetail): bool
    {
        return false;
    }

    public function forceDelete(User $user, InvoiceDetail $invoiceDetail): bool
    {
        return false;
    }
}
