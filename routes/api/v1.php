<?php

use App\Http\Controllers\Api\V1\EmployeeController;
use App\Http\Controllers\Api\V1\OfficeController;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Http\Middleware\CheckAbilities;

/*
|--------------------------------------------------------------------------
| API v1  (/api/v1/...)
|--------------------------------------------------------------------------
|
| Every route here needs a Sanctum token ("Authorization: Bearer <token>").
| HTTPS is required on the live site, and errors are always JSON (see
| App\Exceptions\Handler). The older endpoints stay in routes/api.php until
| they are moved here.
|
*/

Route::middleware('auth:sanctum')->group(function () {
    // Read-only, but POST by choice: the filters travel in the body, not in the URL.
    Route::middleware(CheckAbilities::class.':offices:read')->group(function () {
        Route::post('/offices/list', [OfficeController::class, 'index'])->name('offices.index');
        Route::post('/offices/{office}', [OfficeController::class, 'show'])->whereNumber('office')->name('offices.show');
    });

    Route::middleware(CheckAbilities::class.':employees:read')->group(function () {
        Route::post('/employees/list', [EmployeeController::class, 'index'])->name('employees.index');
        // Own limiter: every sign-in of the calling system comes from one token.
        Route::post('/employees/check-email', [EmployeeController::class, 'checkEmail'])->name('employees.check-email')
            ->withoutMiddleware('throttle:api')->middleware('throttle:signin-check');
        Route::post('/employees/{id}', [EmployeeController::class, 'show'])->whereNumber('id')->name('employees.show');
    });
});
