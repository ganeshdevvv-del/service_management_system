<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class JobMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $userRole = strtolower(trim($request->user()?->role?->name ?? ''));

        abort_unless(in_array($userRole, ['admin', 'manager'], true), 403);

        return $next($request);
    }
}
