<?php

/**
 * (c) 2026 AKILIMO — https://akilimo.org
 *
 * For licence information, see the LICENCE file.
 */

use App\Enums\EnumUserRole;
use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\ApiKeyController;
use App\Http\Controllers\Admin\AppVersionController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\FeedbackController;
use App\Http\Controllers\Admin\MessageController;
use App\Http\Controllers\Admin\PhoneTestController;
use App\Http\Controllers\Admin\RequestLogController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

// ── Admin — public ─────────────────────────────────────────────────────────────
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', [AdminAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AdminAuthController::class, 'login'])->middleware('throttle:admin-login')->name('login.post');
});

// ── Admin — authenticated (admin + partner) ────────────────────────────────────
Route::prefix('admin')->name('admin.')->middleware(['auth:web', 'role:' . EnumUserRole::adminMiddlewareParam()])->group(function () {
    Route::post('/logout', [AdminAuthController::class, 'logout'])->name('logout');
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // API Keys (partners manage their own keys)
    Route::patch('api-keys/{id}/revoke', [ApiKeyController::class, 'revoke'])->name('api-keys.revoke');
    Route::patch('api-keys/{id}/activate', [ApiKeyController::class, 'activate'])->name('api-keys.activate');
    Route::resource('api-keys', ApiKeyController::class)
        ->except(['show'])
        ->parameters(['api-keys' => 'id']);

    // Monitoring (partners can view their own request/feedback data)
    Route::get('requests', [RequestLogController::class, 'index'])->name('requests.index');
    Route::get('requests/{id}', [RequestLogController::class, 'show'])->name('requests.show');
    Route::get('feedback', [FeedbackController::class, 'index'])->name('feedback.index');

    // ── Admin-only routes ──────────────────────────────────────────────────────
    Route::middleware('role:' . EnumUserRole::Admin->value)->group(function () {
        // Make a request's PDF report again from its stored payload (calls the compute service)
        Route::post('requests/{id}/report', [RequestLogController::class, 'regenerateReport'])
            ->middleware('throttle:write')->name('requests.report');

        // Users
        Route::resource('users', UserController::class)
            ->except(['show'])
            ->parameters(['users' => 'user']);

        // Which mobile app versions are current, and which are no longer allowed to run
        Route::get('app-versions', [AppVersionController::class, 'index'])->name('app-versions.index');
        Route::put('app-versions/{platform}', [AppVersionController::class, 'update'])->name('app-versions.update');
        // What testers entered on the phone test page (/phone-test), and the pictures they attached
        Route::get('phone-tests', [PhoneTestController::class, 'index'])->name('phone-tests.index');
        Route::get('phone-tests/{id}', [PhoneTestController::class, 'show'])->whereNumber('id')->name('phone-tests.show');
        Route::get('phone-tests/{id}/screenshots/{shot}', [PhoneTestController::class, 'image'])->whereNumber(['id', 'shot'])->name('phone-tests.image');
        // Messages for the mobile app's inbox, pushed through FCM
        Route::get('messages', [MessageController::class, 'index'])->name('messages.index');
        Route::get('messages/recipients', [MessageController::class, 'recipients'])->name('messages.recipients');
        Route::get('messages/audience', [MessageController::class, 'audience'])->name('messages.audience');
        Route::post('messages', [MessageController::class, 'store'])->middleware('throttle:write')->name('messages.store');

        // Prices and fertilizers, then reference data and other lookup lists
        require __DIR__ . '/admin/pricing.php';
        require __DIR__ . '/admin/lookup-data.php';
    });
});
