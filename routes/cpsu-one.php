<?php

use App\Http\Controllers\CpsuOneSsoController;
use Illuminate\Support\Facades\Route;

// CPSU ONE sign-in. Loaded from routes/web.php: require __DIR__.'/cpsu-one.php';
// maintenance.login: like every other sign-in, it shows the maintenance page while maintenance mode is on.
Route::get('sso/cpsu-one', CpsuOneSsoController::class)
    ->middleware(['maintenance.login', 'throttle:20,1'])
    ->name('cpsu-one-sso');
