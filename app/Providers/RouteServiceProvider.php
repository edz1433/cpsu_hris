<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\LoginAuthController;
use App\Http\Middleware\NoCacheMiddleware;
use App\Http\Middleware\RequireHttps;
use Laravel\Sanctum\PersonalAccessToken;

class RouteServiceProvider extends ServiceProvider
{
    /**
     * The path to the "home" route for your application.
     *
     * This is used by Laravel authentication to redirect users after login.
     *
     * @var string
     */
    public const HOME = '/home';

    /**
     * The controller namespace for the application.
     *
     * When present, controller route declarations will automatically be prefixed with this namespace.
     *
     * @var string|null
     */
    // protected $namespace = 'App\\Http\\Controllers';

    /**
     * Define your route model bindings, pattern filters, etc.
     *
     * @return void
     */
    public function boot()
    {
        $this->configureRateLimiting();

        // With cached routes, Laravel 9 trims the trailing slash from the
        // request URI. When installed below a path such as /hris/public/, this
        // loses the base path and the cached matcher rejects GET /.
        // A dynamic route lets the normal Laravel matcher handle that request.
        $this->booted(function () {
            $this->app->booted(function () {
                if ($this->app->routesAreCached()) {
                    Route::middleware(['web', 'maintenance.login', NoCacheMiddleware::class])
                        ->get('/', [LoginAuthController::class, 'getLogin']);
                }
            });
        });

        $this->routes(function () {
            Route::prefix('api')
                ->middleware('api')
                ->namespace($this->namespace)
                ->group(base_path('routes/api.php'));

            // Versioned API. New endpoints go here; routes/api.php holds the older ones.
            Route::prefix('api/v1')
                ->name('api.v1.')
                ->middleware([RequireHttps::class, 'api'])
                ->group(base_path('routes/api/v1.php'));

            Route::middleware('web')
                ->namespace($this->namespace)
                ->group(base_path('routes/web.php'));
        });
    }

    /**
     * Configure the rate limiters for the application.
     *
     * @return void
     */
    /** Rate-limit key: the API token when there is one, else the user, else the IP. */
    private function apiThrottleKey(Request $request): string
    {
        $user = $request->user();
        $token = $user && method_exists($user, 'currentAccessToken') ? $user->currentAccessToken() : null;

        if ($token instanceof PersonalAccessToken) {
            return 'token:'.$token->getKey();
        }

        return (string) ($user?->id ?: $request->ip());
    }

    protected function configureRateLimiting()
    {
        // API v1: many systems share ONE token, so a token's bucket is large (600/min).
        // Other callers (old routes in api.php, no token): 60/min per user, else per IP.
        RateLimiter::for('api', function (Request $request) {
            $key = $this->apiThrottleKey($request);

            return Limit::perMinute(str_starts_with($key, 'token:') ? 600 : 60)->by($key);
        });

        // HR Kiosk DTR uploads (/api/dtrs): own bucket, so kiosks behind a campus IP don't use up Time Entry's 'api' limit.
        // Kept modest: the endpoint has no authentication. A kiosk uploads at most ~4/min (plus manual syncs).
        RateLimiter::for('kiosk', function (Request $request) {
            return Limit::perMinute(120)->by('kiosk:'.$request->ip());
        });

        // CPSU Time Entry employee flows (/api/app/*, ~6 calls per punch): a campus on one Wi-Fi IP needs far more than 60/min at peak.
        // Admin, directory and legacy routes stay on 'api'.
        RateLimiter::for('timeentry', function (Request $request) {
            return Limit::perMinute(360)->by('te:'.$request->ip());
        });

        // API v1 email check: one calling system signs in many people with a single token.
        RateLimiter::for('signin-check', function (Request $request) {
            return Limit::perMinute(600)->by('signin-check:'.$this->apiThrottleKey($request));
        });

        // Slow down password and code guessing per account (or per browser for codes).
        // The per-address cap is loose on purpose: a whole campus can share one IP.
        $tooMany = fn () => redirect()->route('getLogin')
            ->with('error', 'Too many sign-in attempts. Please wait a minute and try again.');
        RateLimiter::for('login', function (Request $request) use ($tooMany) {
            $username = strtolower(trim((string) $request->input('username')));
            return [
                Limit::perMinute(5)->by('login:'.$username.'|'.$request->ip())->response($tooMany),
                Limit::perMinute(300)->by('login-ip:'.$request->ip())->response($tooMany),
            ];
        });

        RateLimiter::for('verify-code', function (Request $request) use ($tooMany) {
            return [
                Limit::perMinute(5)->by('verify:'.$request->session()->getId())->response($tooMany),
                Limit::perMinute(300)->by('verify-ip:'.$request->ip())->response($tooMany),
            ];
        });
    }
}
