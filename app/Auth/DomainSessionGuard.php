<?php

declare(strict_types=1);

namespace App\Auth;

use Illuminate\Auth\SessionGuard;

class DomainSessionGuard extends SessionGuard
{
    public function getRecallerName(): string
    {
        $sessionCookieName = (string) config('session.cookie', 'renastour-session-customer');

        return 'remember_'.$this->name.'_'.sha1(static::class.'|'.$sessionCookieName);
    }
}
