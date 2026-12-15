<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller as BaseController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * CPSU ONE sign-in: checks the signed link CPSU ONE sends and logs the employee in.
 * Link: ?email=<lowercased email>&timestamp=<unix seconds>&sso_token=<hex HMAC-SHA256 of "email|timestamp">
 *
 * HRIS specifics (docs/CPSU-ONE-SSO-PREREQUISITE.md, Step 0):
 * - The email is the employee's org_email (what CPSU ONE checks via /api/v1/employees/check-email),
 *   not users.username: HR admin accounts (guard "web") are not signed in this way.
 * - Only active employees (stat_1 = 1); an email shared by two employees is refused.
 * - Logs in on the "employee" guard and lands on the dashboard, like Google sign-in.
 * - Extends Laravel's base controller, not App\Http\Controllers\Controller: that one's constructor
 *   runs the notification-bell queries on every HTML request, and this endpoint only redirects.
 */
class CpsuOneSsoController extends BaseController
{
    public function __invoke(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'timestamp' => ['required', 'integer'],
            'sso_token' => ['required', 'string', 'size:64'],
        ]);

        $email = Str::lower(trim($data['email']));
        $secret = (string) config('services.cpsu_one.secret');

        $valid = strlen($secret) >= 32
            && abs(now()->timestamp - (int) $data['timestamp']) <= 60                                        // expires after 60 s
            && hash_equals(hash_hmac('sha256', $email.'|'.$data['timestamp'], $secret), $data['sso_token']) // signed by CPSU ONE
            && Cache::add('cpsu-one-sso:'.$data['sso_token'], true, now()->addMinutes(2));                  // usable once

        // Existing, active employees only; an email on two records is ambiguous, so refuse it.
        $matches = $valid
            ? Employee::whereRaw('LOWER(TRIM(org_email)) = ?', [$email])->limit(2)->get()
            : collect();
        $employee = $matches->count() === 1 && (int) $matches->first()->stat_1 === 1 ? $matches->first() : null;

        if (! $employee) {
            Log::warning('cpsu-one-sso.rejected', ['ip' => $request->ip()]); // never log the token or email

            return redirect()->route('getLogin')->with('error',
                'This sign-in link has expired or your account is not registered here. Open HRIS again from CPSU ONE.');
        }

        // Someone else (or an HR admin) is signed in on this browser: switch to the CPSU ONE employee.
        if (Auth::guard('web')->check() || (Auth::guard('employee')->check() && Auth::guard('employee')->id() !== $employee->getKey())) {
            Auth::guard('web')->logout();
            Auth::guard('employee')->logout();
            $request->session()->invalidate();
        }

        Auth::guard('employee')->login($employee);
        $request->session()->regenerate();
        Log::info('cpsu-one-sso.login', ['employee_id' => $employee->getKey()]);

        return redirect()->route('dashboard'); // the redirect also removes the token from the address bar
    }
}
