<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Lets CPSU ONE show HRIS inside its in-app tabs, and no other site
 * (docs/CPSU-ONE-SSO-PREREQUISITE.md, Part A).
 * Allowed parents come from CPSU_ONE_FRAME_ANCESTORS (space-separated); "*" is never allowed.
 * HRIS sends no Content-Security-Policy today; if a response ever has one, frame-ancestors is appended to it.
 */
class AllowCpsuOneFrame
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        $ancestors = implode(' ', array_filter(
            preg_split('/\s+/', trim((string) config('services.cpsu_one.frame_ancestors'))),
            fn ($source) => $source !== '' && $source !== '*'
        ));

        if ($ancestors !== '') {
            $response->headers->remove('X-Frame-Options'); // the old header cannot list several sites; CSP replaces it

            $frame = "frame-ancestors 'self' {$ancestors}";
            $existing = trim((string) $response->headers->get('Content-Security-Policy'), " ;");
            $response->headers->set('Content-Security-Policy', $existing === '' ? $frame : "{$existing}; {$frame}");
        }

        return $response;
    }
}
