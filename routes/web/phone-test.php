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
    // A fresh CSRF token for a page left open until its session expired; the page keeps its pending answers
    Route::get('/csrf', [PhoneTestController::class, 'csrf'])->middleware('throttle:read')->name('csrf');
    Route::post('/runs', [PhoneTestController::class, 'create'])->middleware('throttle:sensitive')->name('create');

    Route::prefix('runs/{token}')->whereUuid('token')->group(function () {
        // Pictures are read again on every page load, so they use the read limit, not the one for saving
        Route::get('/screenshots/{id}', [PhoneTestController::class, 'image'])->whereNumber('id')->middleware('throttle:read')->name('image');

        Route::middleware('throttle:phone-test')->group(function () {
            Route::get('/', [PhoneTestController::class, 'state'])->name('state');
            Route::put('/', [PhoneTestController::class, 'save'])->name('save');
            Route::post('/screenshots', [PhoneTestController::class, 'upload'])->name('upload');
            Route::delete('/screenshots/{id}', [PhoneTestController::class, 'remove'])->whereNumber('id')->name('remove');
        });
    });
});
