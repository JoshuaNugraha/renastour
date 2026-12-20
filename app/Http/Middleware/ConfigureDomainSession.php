<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Services\DomainSessionService;
use Closure;
use Illuminate\Cookie\CookieJar;
use Illuminate\Http\Request;
use Illuminate\Session\SessionManager;
use Symfony\Component\HttpFoundation\Response;

class ConfigureDomainSession
{
    public function __construct(
        private readonly DomainSessionService $domainSessionService,
        private readonly SessionManager $sessionManager,
        private readonly CookieJar $cookieJar,
    ) {}

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $this->domainSessionService->applyForHost(
            $request->getHost(),
            $this->sessionManager,
            $this->cookieJar,
        );

        return $next($request);
    }
}
