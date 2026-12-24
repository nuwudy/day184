<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\GoogleDriveController;
use App\Livewire\GrowTab;
use App\Livewire\MirrorTab;
use App\Livewire\Onboarding;
use App\Livewire\SettingsPage;
use App\Livewire\TodayFeed;
use Illuminate\Support\Facades\Route;

// Standard Auth Routes (ready for public multi-user launch at day184.com)
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// Core Day 184 App Routes
Route::middleware('auth')->group(function () {
    Route::get('/onboarding', Onboarding::class)->name('onboarding');
    Route::get('/', TodayFeed::class)->name('today');
    Route::get('/mirror', MirrorTab::class)->name('mirror');
    Route::get('/grow', GrowTab::class)->name('grow');
    Route::get('/settings', SettingsPage::class)->name('settings');

    Route::get('/settings/export-json', [GoogleDriveController::class, 'downloadJson'])
        ->name('settings.export-json');
    Route::post('/settings/timezone', function (\Illuminate\Http\Request $request) {
        $tz = $request->string('timezone')->toString();
        if (in_array($tz, timezone_identifiers_list(), true)) {
            $request->user()->update(['timezone' => $tz]);
        }

        return response()->json(['ok' => true]);
    })->name('settings.timezone');
    Route::get('/settings/google-drive/connect', [GoogleDriveController::class, 'connect'])
        ->name('google-drive.connect');
    Route::get('/settings/google-drive/callback', [GoogleDriveController::class, 'callback'])
        ->name('google-drive.callback');
});
