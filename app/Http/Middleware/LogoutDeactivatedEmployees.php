<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Signs an employee out as soon as their account is deactivated (employees.stat_1 is no longer 1),
 * on their next request. Open pages notice within ~3 s through the heartbeat in layouts/master
 * (GET /maintenance-status), which gets a 401 and reloads the login page.
 *
 * Signing in is already refused for deactivated employees (password, Google and CPSU ONE sign-in);
 * this covers sessions that were open when the account was deactivated.
 * The session guard reloads the employee from the database on every request, so stat_1 is current.
 */
class LogoutDeactivatedEmployees
{
    public const MESSAGE = 'Your account has been deactivated. Please contact HR.';

    public function handle(Request $request, Closure $next)
    {
        $employee = Auth::guard('employee')->user();

        // Only when the status was loaded (a signed-in employee is always the full row); a loaded NULL counts
        // as not active, like at sign-in, but a model built without the column is not judged.
        if ($employee && array_key_exists('stat_1', $employee->getAttributes()) && (int) $employee->stat_1 !== 1) {
            Auth::guard('employee')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            $request->session()->flash('error', self::MESSAGE); // shown on the login page

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['message' => self::MESSAGE], 401);
            }

            return redirect()->route('getLogin');
        }

        return $next($request);
    }
}
