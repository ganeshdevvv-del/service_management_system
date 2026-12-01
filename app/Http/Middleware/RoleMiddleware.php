<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string $role): Response
    {
        $userRole = strtolower(trim($request->user()?->role?->name ?? ''));

        abort_unless($userRole === strtolower($role), 403);

        return $next($request);
    }
}
