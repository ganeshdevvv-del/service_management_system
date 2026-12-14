<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResetSessionAfterServerRestart
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (PHP_SAPI !== 'cli-server' && ! app()->environment('testing')) {
            return $next($request);
        }

        $processId = getmypid();

        if ($processId === false) {
            throw new \RuntimeException('Unable to determine the web server process ID.');
        }

        if ($request->session()->get('_server_process_id') !== $processId) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            $request->session()->put('_server_process_id', $processId);
        }

        return $next($request);
    }
}
