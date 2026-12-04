<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminAccess
{
    public function __construct(private readonly Authenticate $authenticate)
    {
    }

    public function handle(Request $request, Closure $next, ...$guards): Response
    {
        if (! config('app.admin_auth_enabled')) {
            return $next($request);
        }

        return $this->authenticate->handle($request, $next, ...$guards);
    }
}