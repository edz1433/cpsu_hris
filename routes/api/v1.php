<?php

use App\Http\Controllers\Api\FdtController;
use App\Http\Controllers\Api\V1\AnnouncementController;
use App\Http\Controllers\Api\V1\EmployeeController;
use App\Http\Controllers\Api\V1\OfficeController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API v1  (/api/v1/...)
|--------------------------------------------------------------------------
|
| Every route here needs a Sanctum token ("Authorization: Bearer <token>").
| One valid token opens every route below: there are no per-route abilities.
| All systems share the same token, so they share its rate limit: 600/min
| (check-email: its own 600/min). See RouteServiceProvider::configureRateLimiting.
| HTTPS is required on the live site, and errors are always JSON (see
| App\Exceptions\Handler). The older endpoints stay in routes/api.php until
| they are moved here.
|
*/

/*
Tokens (App\Console\Commands\ApiToken). Each command is on its own line, ready to copy.

Create a token (printed once; give it to the calling system):
php artisan api:token create --user=hrisadmin@cpsu.edu.ph --name="General system"

List tokens:
php artisan api:token list

Revoke a token (replace ID with the number from the list):
php artisan api:token revoke --id=ID
*/

Route::middleware('auth:sanctum')->group(function () {
    // Read-only, but POST by choice: the filters travel in the body, not in the URL.
    Route::post('/offices/list', [OfficeController::class, 'index'])->name('offices.index');
    Route::post('/offices/{office}', [OfficeController::class, 'show'])->whereNumber('office')->name('offices.show');

    Route::post('/employees/list', [EmployeeController::class, 'index'])->name('employees.index');
    // Own limiter: every sign-in of the calling system comes from one token.
    Route::post('/employees/check-email', [EmployeeController::class, 'checkEmail'])->name('employees.check-email')
        ->withoutMiddleware('throttle:api')->middleware('throttle:signin-check');
    Route::post('/employees/{id}', [EmployeeController::class, 'show'])->whereNumber('id')->name('employees.show');

    // Active announcements (visible and running now). Body: campus_id (optional).
    Route::post('/announcements/list', [AnnouncementController::class, 'index'])->name('announcements.index');

    // FDT sync: offices, campuses and employees changed since "updated_since".
    // Body: updated_since, page, per_page (max 100), after. Send If-None-Match for a 304.
    Route::post('/fdt/sync', [FdtController::class, 'sync'])->name('fdt.sync');
});
