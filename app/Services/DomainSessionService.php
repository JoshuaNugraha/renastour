<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\SessionScope;
use Illuminate\Cookie\CookieJar;
use Illuminate\Session\SessionManager;
use Illuminate\Session\Store;

class DomainSessionService
{
    public function resolveScope(string $host): SessionScope
    {
        $adminDomain = strtolower(trim((string) config('app.admin_domain')));

        if ($adminDomain !== '' && strtolower(trim($host)) === $adminDomain) {
            return SessionScope::Admin;
        }

        return SessionScope::Customer;
    }

    /**
     * @return array{cookie: string, domain: ?string}
     */
    public function resolveSessionConfig(SessionScope $sessionScope): array
    {
        return match ($sessionScope) {
            SessionScope::Admin => [
                'cookie' => (string) config('session.admin_cookie', 'renastour-session-admin'),
                'domain' => null,
            ],
            SessionScope::Customer => [
                'cookie' => (string) config('session.customer_cookie', 'renastour-session-customer'),
                'domain' => $this->normalizeCookieDomain(config('session.customer_domain')),
            ],
        };
    }

    public function applyForHost(string $host, SessionManager $sessionManager, CookieJar $cookieJar): SessionScope
    {
        $sessionScope = $this->resolveScope($host);
        $sessionConfig = $this->resolveSessionConfig($sessionScope);

        config()->set('session.cookie', $sessionConfig['cookie']);
        config()->set('session.domain', $sessionConfig['domain']);

        $cookieJar->setDefaultPathAndDomain(
            (string) config('session.path', '/'),
            $sessionConfig['domain'],
            config('session.secure'),
            config('session.same_site'),
        );

        foreach ($sessionManager->getDrivers() as $sessionDriver) {
            if ($sessionDriver instanceof Store) {
                $sessionDriver->setName($sessionConfig['cookie']);
            }
        }

        return $sessionScope;
    }

    private function normalizeCookieDomain(mixed $domain): ?string
    {
        if (! is_string($domain) || trim($domain) === '') {
            return null;
        }

        return $domain;
    }
}
