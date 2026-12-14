<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

// Refuses plain HTTP when the site itself is HTTPS (APP_URL), so tokens are never accepted unencrypted.
// Local development on http:// is not affected.
class RequireHttps
{
    public function handle(Request $request, Closure $next)
    {
        // X-Forwarded-Proto: the live site may sit behind a proxy that handles HTTPS.
        $secure = $request->secure() || strtolower((string) $request->header('X-Forwarded-Proto')) === 'https';

        if (! $secure && str_starts_with((string) config('app.url'), 'https://')) {
            return response()->json(['message' => 'HTTPS is required.'], 403);
        }

        return $next($request);
    }
}
