# CPSU ONE SSO prerequisite: one-click sign-in for CPSU systems

For the developer of any CPSU system whose users log in with the **email recorded in HRIS** (HRIS `org_email`, e.g. `juan.delacruz@cpsu.edu.ph`): CISS, DocTrack, Procurement, Supply, SNOW Ticketing and the rest. After this, an employee signed in to CPSU ONE opens the system with one click, already logged in.

## Before you start (people, not the agent)

Every CPSU system is Laravel and its users log in with the same email HRIS has, so only these need to be true:

- [ ] Accounts already exist in the system (this never creates them).
- [ ] The system is served over **HTTPS** and its server clock is synced (NTP).
- [ ] The system is registered in CPSU ONE → Admin → System Directory, and you know its **code** (e.g. `CISS`).

## How to start (recommended)

1. Copy this file into the system's repository as `docs/CPSU-ONE-SSO-PREREQUISITE.md`.
2. Open `CPSU-ONE-SSO-PROMPTS.md` (next to this file) and send its two prompts to your AI coding agent in that repository, in order: **Prompt 1** collects the system's details and changes nothing; **Prompt 2** sets up the sign-in. Change only the System, Domain and Code lines.

The **code must match** the system's code in CPSU ONE → Admin → System Directory, because CPSU ONE finds the secret by it.

**Alternative** (the agent cannot read files, e.g. a chat window): replace the placeholders below yourself and paste everything below the line.

| Placeholder     | Meaning                                 | Example                           |
| --------------- | --------------------------------------- | --------------------------------- |
| `<SYSTEM_NAME>` | The system's name                       | CISS (Faculty Information System) |
| `<SYSTEM_CODE>` | Its code in CPSU ONE's System Directory | `CISS`                            |
| `<SYSTEM_URL>`  | Its address                             | `https://ciss.snow.cpsu.edu.ph`   |

The code below is copied from `docs/integration-kit/laravel/`; if that kit changes, update this file too.

---

You are working in the codebase of **<SYSTEM_NAME>**, served at `<SYSTEM_URL>`. Its users log in with the email recorded for them in CPSU HRIS. Add **CPSU ONE sign-in** so that an employee who is already signed in to CPSU ONE (`https://one.cpsu.edu.ph`) and opens this system there arrives **already logged in**, with no login form, and so that the system can be shown inside CPSU ONE's in-app tabs.

## How it works (do not change the protocol)

1. The employee opens the system in CPSU ONE. CPSU ONE checks access, then redirects the browser to the system's registered address with three query parameters:
   `?email=<lowercased email>&timestamp=<unix seconds>&sso_token=<hex HMAC-SHA256 of "email|timestamp">`
2. The email is the one CPSU ONE got from HRIS when the employee signed in. The HMAC key is a secret shared only by CPSU ONE and this system (64 hex characters); every system has its own.
3. The system checks the signature, refuses links older than 60 seconds, refuses a token used before, finds the **existing** account with that email and logs it in. It never creates accounts.
4. CPSU ONE may frame the system; no other site may.

## Step 0: check before you write anything

- The system is Laravel and its users log in with their HRIS email; do not check that. Note the Laravel version (`bootstrap/app.php` for 11+, `app/Http/Kernel.php` for 10 or older).
- Find the user model and the column that holds the employee's CPSU email. The code below assumes `App\Models\User` and `email`; change both if the system differs. Compare emails lowercased.
- Find the login route name. The code assumes `login`.
- Find whether the system has an "active/disabled" flag on users. If it does, add it to the user lookup so disabled accounts are refused.
- Check that a cache store works (`CACHE_STORE`/`CACHE_DRIVER`); the one-time check uses it. With several servers it must be a shared store (database or Redis), not `file`.
- Do not change existing login, CSRF or session behavior beyond what is listed here.

## Step 1: create these files

### `app/Http/Controllers/CpsuOneSsoController.php`

```php
<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * CPSU ONE sign-in: checks the signed link CPSU ONE sends and logs the employee in.
 * Link: ?email=<lowercased email>&timestamp=<unix seconds>&sso_token=<hex HMAC-SHA256 of "email|timestamp">
 */
class CpsuOneSsoController extends Controller
{
    public function __invoke(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'timestamp' => ['required', 'integer'],
            'sso_token' => ['required', 'string', 'size:64'],
        ]);

        $email = Str::lower($data['email']);
        $secret = (string) config('services.cpsu_one.secret');

        $valid = strlen($secret) >= 32
            && abs(now()->timestamp - (int) $data['timestamp']) <= 60                                        // expires after 60 s
            && hash_equals(hash_hmac('sha256', $email.'|'.$data['timestamp'], $secret), $data['sso_token']) // signed by CPSU ONE
            && Cache::add('cpsu-one-sso:'.$data['sso_token'], true, now()->addMinutes(2));                  // usable once

        // Existing accounts only. Add the system's own "active" check here if it has one.
        $user = $valid ? User::where('email', $email)->first() : null;

        if (! $user) {
            Log::warning('cpsu-one-sso.rejected', ['ip' => $request->ip()]); // never log the token

            return redirect()->route('login')->withErrors([
                'email' => 'This sign-in link has expired or your account is not registered here. Open the system again from CPSU ONE.',
            ]);
        }

        // Someone else signed in on this browser: switch to the CPSU ONE user.
        if (Auth::check() && Auth::id() !== $user->getKey()) {
            Auth::logout();
            $request->session()->invalidate();
        }

        Auth::login($user);
        $request->session()->regenerate();
        Log::info('cpsu-one-sso.login', ['user_id' => $user->getKey()]);

        return redirect()->intended('/'); // the redirect also removes the token from the address bar
    }
}
```

### `app/Http/Middleware/ForwardCpsuOneLogin.php`

CPSU ONE may send the link to any of the system's pages (for example `/login`). This sends it to the sign-in route first.

```php
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Any page opened from CPSU ONE with a sign-in token (e.g. /login?email=…&sso_token=…) goes to the cpsu-one-sso route first. */
class ForwardCpsuOneLogin
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->isMethod('GET')
            && $request->filled(['sso_token', 'email', 'timestamp'])
            && ! $request->routeIs('cpsu-one-sso')) {
            return redirect()->route('cpsu-one-sso', $request->only(['email', 'timestamp', 'sso_token']));
        }

        return $next($request);
    }
}
```

### `app/Http/Middleware/AllowCpsuOneFrame.php`

```php
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Lets CPSU ONE show this system inside its in-app tabs, and no other site.
 * Allowed parents come from CPSU_ONE_FRAME_ANCESTORS (space-separated).
 */
class AllowCpsuOneFrame
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        $ancestors = trim((string) config('services.cpsu_one.frame_ancestors'));

        if ($ancestors !== '') {
            $response->headers->remove('X-Frame-Options'); // the old header cannot list several sites; CSP replaces it
            $response->headers->set('Content-Security-Policy', "frame-ancestors 'self' {$ancestors}");
        }

        return $response;
    }
}
```

If the system already sends its own `Content-Security-Policy`, append `frame-ancestors 'self' <ancestors>` to that policy instead of replacing it.

### `routes/cpsu-one.php`

```php
<?php

use App\Http\Controllers\CpsuOneSsoController;
use Illuminate\Support\Facades\Route;

// CPSU ONE sign-in. Loaded from routes/web.php: require __DIR__.'/cpsu-one.php';
Route::get('sso/cpsu-one', CpsuOneSsoController::class)
    ->middleware('throttle:20,1')
    ->name('cpsu-one-sso');
```

### `tests/Feature/CpsuOneSsoTest.php`

```php
<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CpsuOneSsoTest extends TestCase
{
    use RefreshDatabase;

    private string $secret = '0123456789abcdef0123456789abcdef0123456789abcdef0123456789abcdef';

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.cpsu_one.secret' => $this->secret, 'services.cpsu_one.frame_ancestors' => 'https://one.cpsu.edu.ph']);
    }

    private function link(string $email, ?int $time = null, ?string $secret = null): array
    {
        $time ??= now()->timestamp;

        return ['email' => $email, 'timestamp' => $time,
            'sso_token' => hash_hmac('sha256', strtolower($email).'|'.$time, $secret ?? $this->secret)];
    }

    public function test_a_signed_link_logs_the_employee_in_once()
    {
        $user = User::factory()->create(['email' => 'juan@cpsu.edu.ph']);
        $link = $this->link('Juan@cpsu.edu.ph');

        $this->get(route('cpsu-one-sso', $link))->assertRedirect('/');
        $this->assertAuthenticatedAs($user);

        auth()->logout();
        $this->get(route('cpsu-one-sso', $link))->assertRedirect(route('login')); // replay refused
        $this->assertGuest();
    }

    public function test_bad_expired_or_unknown_links_are_refused()
    {
        User::factory()->create(['email' => 'juan@cpsu.edu.ph']);

        foreach ([
            $this->link('juan@cpsu.edu.ph', secret: str_repeat('x', 64)), // wrong secret
            $this->link('juan@cpsu.edu.ph', now()->timestamp - 300),     // expired
            $this->link('nobody@cpsu.edu.ph'),                            // not registered
        ] as $link) {
            $this->get(route('cpsu-one-sso', $link))->assertRedirect(route('login'));
            $this->assertGuest();
        }
    }

    public function test_login_page_forwards_signed_links_and_cpsu_one_may_frame_pages()
    {
        $link = $this->link('juan@cpsu.edu.ph');

        $this->get(route('login', $link))->assertRedirect(route('cpsu-one-sso', $link));
        $this->get(route('login'))->assertHeader('Content-Security-Policy', "frame-ancestors 'self' https://one.cpsu.edu.ph");
    }
}
```

Adjust the factory fields if the system's user factory needs more (for example an `active` flag), and the redirect target if `redirect()->intended('/')` is not the system's home.

## Step 2: wire them in

1. **Route.** At the end of `routes/web.php`:

    ```php
    require __DIR__.'/cpsu-one.php';
    ```

2. **Middleware.** Laravel 11 or newer, in `bootstrap/app.php` inside `->withMiddleware(function (Middleware $middleware) {`:

    ```php
    $middleware->web(append: [
        \App\Http\Middleware\ForwardCpsuOneLogin::class,
        \App\Http\Middleware\AllowCpsuOneFrame::class,
    ]);
    ```

    Laravel 10 or older: add both classes at the end of the `'web'` group in `app/Http/Kernel.php`.

3. **Config.** In `config/services.php`, inside the returned array (merge into an existing `cpsu_one` entry if there is one):

    ```php
    'cpsu_one' => [
        'secret' => env('CPSU_ONE_SSO_SECRET'),
        'frame_ancestors' => env('CPSU_ONE_FRAME_ANCESTORS'),
    ],
    ```

4. **`.env.example`** (keys only, no values) and the real **`.env`**:

    ```dotenv
    # Shared with CPSU ONE only (its CPSU_SYSTEM_SSO_SECRETS entry <SYSTEM_CODE>=...). Make it with: openssl rand -hex 32
    CPSU_ONE_SSO_SECRET=
    # Sites allowed to show this system in a frame (space-separated)
    CPSU_ONE_FRAME_ANCESTORS="https://one.cpsu.edu.ph"
    # Keep the login cookie inside CPSU ONE's frame (requires HTTPS)
    SESSION_SAME_SITE=none
    SESSION_SECURE_COOKIE=true
    ```

    Never commit the real secret.

## Step 3: verify

```bash
php artisan config:clear
php artisan route:list --name=cpsu-one-sso
php artisan test --filter=CpsuOneSsoTest
php artisan test
```

All tests must pass, including the system's existing ones. Then report: the files you added, the files you changed, any adjustment you made (user model, email column, active check, CSP merge, login route name), and the test results as they actually came out.

## Rules

- The secret lives only in `.env`. Never log it, the token or the full link.
- Do not create accounts from the link, and do not weaken the 60-second window or the one-time check.
- The server clock must be correct (NTP), or every link looks expired.
- Do not change the system's normal login; it must keep working for people who do not come from CPSU ONE.

---

## After the agent is done (people, not the agent)

Repeat for each system; every system gets its **own** secret.

1. **Make the secret:** `openssl rand -hex 32`.
2. **The system's server:** put it in `CPSU_ONE_SSO_SECRET`, deploy, run `php artisan config:clear`.
3. **CPSU ONE server:** add it to `CPSU_SYSTEM_SSO_SECRETS` under the system's code, comma-separated with the others, e.g. `CPSU_SYSTEM_SSO_SECRETS="HRIS=<secret1>,CISS=<secret2>,DOCTRACK=<secret3>"`, then `php artisan config:clear`. The key must match the system's **code** in the System Directory (case does not matter).
4. **CPSU ONE → Admin → System Directory → the system:** URL `<SYSTEM_URL>` (or its login page), Integration method **CPSU ONE sign-in**, status Active.
5. **Try it:** sign in to CPSU ONE, open the system. You should land in it logged in. If you get its login page with "This sign-in link has expired…", check that both secrets match, both clocks are right, and your HRIS email exists as an account in the system.

## Systems

Track each system here as it is connected.

| System   | Code       | Address                           | Receiver added                                                        | Secret set on both sides | Tested |
| -------- | ---------- | --------------------------------- | --------------------------------------------------------------------- | ------------------------ | ------ |
| CISS     | `CISS`     | `https://ciss.snow.cpsu.edu.ph`   | ☐                                                                     | ☐                        | ☐      |
| DocTrack | `DOCTRACK` | `https://is.cpsu.edu.ph/doctrack` | Has `/sso/konekta`; needs only the frame part (kit README, section B) | ☐                        | ☐      |
