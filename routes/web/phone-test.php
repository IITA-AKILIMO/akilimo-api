<?php

/**
 * (c) 2026 AKILIMO — https://akilimo.org
 *
 * For licence information, see the LICENCE file.
 */

use App\Http\Controllers\Web\PhoneTestController;
use Illuminate\Support\Facades\Route;

// The phone test page for testers: no sign-in, a run is found by its random token. Switched off with the playground
// (PLAYGROUND_ENABLED=false answers 404 here too).
Route::middleware('playground')->prefix('phone-test')->name('phone-test.')->group(function () {
    Route::get('/', [PhoneTestController::class, 'show'])->name('show');
    Route::post('/runs', [PhoneTestController::class, 'create'])->middleware('throttle:sensitive')->name('create');

    Route::prefix('runs/{token}')->whereUuid('token')->middleware('throttle:write')->group(function () {
        Route::get('/', [PhoneTestController::class, 'state'])->name('state');
        Route::put('/', [PhoneTestController::class, 'save'])->name('save');
        Route::post('/screenshots', [PhoneTestController::class, 'upload'])->name('upload');
        Route::get('/screenshots/{id}', [PhoneTestController::class, 'image'])->whereNumber('id')->name('image');
        Route::delete('/screenshots/{id}', [PhoneTestController::class, 'remove'])->whereNumber('id')->name('remove');
    });
});
