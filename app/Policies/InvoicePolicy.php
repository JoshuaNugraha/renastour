<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Invoice;
use App\Models\User;

class InvoicePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasBackofficeRole() || $user->isVerifiedCustomer();
    }

    public function view(User $user, Invoice $invoice): bool
    {
        if ($user->hasBackofficeRole()) {
            return true;
        }

        return $user->isVerifiedCustomer() && $invoice->user_id === $user->id;
    }

    public function refreshPaymentStatus(User $user, Invoice $invoice): bool
    {
        return $user->hasBackofficeRole();
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Invoice $invoice): bool
    {
        return false;
    }

    public function delete(User $user, Invoice $invoice): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function restore(User $user, Invoice $invoice): bool
    {
        return false;
    }

    public function forceDelete(User $user, Invoice $invoice): bool
    {
        return false;
    }
}
