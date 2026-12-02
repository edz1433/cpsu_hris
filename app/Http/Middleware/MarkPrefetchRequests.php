<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Browsers preload menu pages before they are tapped (speculation rules in
 * partials/mobile-nav) and say so with "Sec-Purpose: prefetch". Laravel 9 only
 * recognises the older "Purpose: prefetch", so without this a preload would be
 * remembered as the page the user was last on. Mapping the header lets
 * $request->prefetch() (and the session's previous-URL logic) see it.
 */
class MarkPrefetchRequests
{
    public function handle(Request $request, Closure $next)
    {
        $purpose = (string) $request->headers->get('Sec-Purpose', '');

        if ($purpose !== '' && stripos($purpose, 'prefetch') !== false && !$request->headers->has('Purpose')) {
            $request->headers->set('Purpose', 'prefetch');
        }

        return $next($request);
    }
}
