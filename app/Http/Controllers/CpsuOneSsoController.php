<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller as BaseController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * CPSU ONE one-click sign-in (docs/CPSU-ONE-SSO-PREREQUISITE.md, Part B). CPSU ONE signs "email|timestamp|CODE"
 * with its private key (RSA-SHA256); HRIS checks it with CPSU ONE's PUBLIC key, fetched from CPSU ONE over HTTPS.
 * No secret is kept here.
 * Link: ?email=<lowercased email>&timestamp=<unix seconds>&aud=<this system's code>&cpsu_sig=<base64url signature>
 *
 * HRIS specifics:
 * - The email is the employee's org_email (what CPSU ONE checks via /api/v1/employees/check-email),
 *   not username: HR admin accounts (guard "web") are not signed in this way.
 * - Only active employees (stat_1 = 1); an email on two employee records is refused.
 * - Logs in on the "employee" guard and lands on the dashboard, like Google sign-in.
 * - Extends Laravel's base controller, not App\Http\Controllers\Controller: that one's constructor
 *   runs the notification-bell queries on every HTML request, and this endpoint only redirects.
 */
class CpsuOneSsoController extends BaseController
{
    private const KEY_CACHE = 'cpsu-one-sso:public-key';

    private const KEY_REFRESH_SECONDS = 600; // a replaced CPSU ONE key reaches HRIS within 10 minutes

    public function __invoke(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'timestamp' => ['required', 'integer'],
            'aud' => ['required', 'string', 'max:50'],
            'cpsu_sig' => ['required', 'string', 'max:1024'],
        ]);

        $email = Str::lower($data['email']);
        $code = Str::upper((string) config('services.cpsu_one.code'));
        $signature = (string) base64_decode(strtr($data['cpsu_sig'], '-_', '+/'));

        // Cheap checks first, so junk links never trigger a key fetch.
        $valid = $code !== ''
            && hash_equals($code, Str::upper($data['aud']))                     // made for HRIS, not another system
            && abs(now()->timestamp - (int) $data['timestamp']) <= 60           // expires after 60 s
            && ($publicKey = $this->publicKey()) !== null
            && openssl_verify("{$email}|{$data['timestamp']}|{$code}", $signature, $publicKey, OPENSSL_ALGO_SHA256) === 1 // signed by CPSU ONE
            && Cache::add('cpsu-one-sso:'.hash('sha256', $data['cpsu_sig']), true, now()->addMinutes(2)); // usable once

        // Existing, active employees only; an email on two records is ambiguous, so refuse it.
        $matches = $valid
            ? Employee::whereRaw('LOWER(TRIM(org_email)) = ?', [$email])->limit(2)->get()
            : collect();
        $employee = $matches->count() === 1 && (int) $matches->first()->stat_1 === 1 ? $matches->first() : null;

        if (! $employee) {
            Log::warning('cpsu-one-sso.rejected', ['ip' => $request->ip()]); // never log the link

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

        return redirect()->route('dashboard'); // the redirect also removes the link from the address bar
    }

    /**
     * CPSU ONE's public key: CPSU_ONE_PUBLIC_KEY if set (local testing, or a server with no outbound access),
     * otherwise fetched from CPSU ONE and cached. If CPSU ONE cannot be reached, the last good key keeps working.
     */
    private function publicKey(): ?\OpenSSLAsymmetricKey
    {
        if ($override = config('services.cpsu_one.public_key')) {
            return openssl_pkey_get_public((string) base64_decode((string) $override)) ?: null;
        }

        $cached = Cache::get(self::KEY_CACHE);
        if (is_array($cached) && now()->timestamp - $cached['at'] < self::KEY_REFRESH_SECONDS) {
            return openssl_pkey_get_public($cached['pem']) ?: null;
        }

        try {
            // Fixed address from config over verified HTTPS, never from the request.
            $pem = Http::timeout(5)->get(rtrim((string) config('services.cpsu_one.url'), '/').'/sso/public-key.pem')->throw()->body();
            if (openssl_pkey_get_public($pem)) {
                Cache::forever(self::KEY_CACHE, ['pem' => $pem, 'at' => now()->timestamp]);

                return openssl_pkey_get_public($pem);
            }
        } catch (Throwable $e) {
            Log::warning('cpsu-one-sso.key-fetch-failed', ['error' => $e->getMessage()]);
        }

        if (is_array($cached)) {
            Cache::forever(self::KEY_CACHE, ['pem' => $cached['pem'], 'at' => now()->timestamp]); // retry in 10 min, not on every click

            return openssl_pkey_get_public($cached['pem']) ?: null;
        }

        return null;
    }
}
