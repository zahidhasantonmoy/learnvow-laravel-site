<?php

use App\Http\Controllers\Auth\WebAuthController;
use App\Http\Controllers\AuthorApplicationWebController;
use App\Http\Controllers\LocaleController;
use Illuminate\Support\Facades\Route;

Route::post('/locale', [LocaleController::class, 'switch'])
    ->name('locale.switch');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [WebAuthController::class, 'showLogin'])
        ->name('login');

    Route::post('/login/otp', [WebAuthController::class, 'requestOtp'])
        ->middleware('throttle:otp')
        ->name('login.otp');

    Route::post('/login/otp/verify', [WebAuthController::class, 'verifyOtp'])
        ->middleware('throttle:otp-verify')
        ->name('login.otp.verify');

    Route::post('/login/email', [WebAuthController::class, 'loginWithEmail'])
        ->middleware('throttle:auth')
        ->name('login.email');

    Route::get('/auth/google/redirect', [WebAuthController::class, 'redirectToGoogle'])
        ->middleware('throttle:auth')
        ->name('auth.google.redirect');

    Route::get('/auth/google/callback', [WebAuthController::class, 'handleGoogleCallback'])
        ->middleware('throttle:auth')
        ->name('auth.google.callback');
});

Route::middleware(['auth', 'account.active'])->group(function (): void {
    Route::post('/logout', [WebAuthController::class, 'logout'])
        ->name('logout');

    Route::get('/become-author', [AuthorApplicationWebController::class, 'show'])
        ->name('author.apply');

    Route::post('/become-author', [AuthorApplicationWebController::class, 'store'])
        ->name('author.apply.store');
});

Route::get('/', function () {
    return view('welcome');
})->name('home');

Route::get('/{locale}', function () {
    return view('welcome');
})->whereIn('locale', ['en', 'bn'])->name('home.localized');
