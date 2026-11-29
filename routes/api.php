<?php
use App\Http\Controllers\Api\SignageController;
use App\Http\Middleware\AuthenticateSignageDevice;
use Illuminate\Support\Facades\Route;

// Stateless device API (api middleware group: no session, cookies or CSRF).
// Throttle runs before authentication so token guessing is rate limited too.
Route::middleware(['throttle:signage', AuthenticateSignageDevice::class])->prefix('signage')->group(function () {
    Route::get('/bundle/{digest}/{filename}', [SignageController::class, 'bundle'])->name('signage.bundle');
    Route::get('/manifest/{deviceId}', [SignageController::class, 'manifest'])->name('signage.manifest');
    Route::get('/release/{publication}', [SignageController::class, 'release'])->name('signage.release');
    Route::post('/heartbeat/{deviceId}', [SignageController::class, 'heartbeat'])->name('signage.heartbeat');
    Route::get('/media/{asset}/{variant}', [SignageController::class, 'media'])->name('signage.media');
});
