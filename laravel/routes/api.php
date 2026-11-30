<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\AuthorApplicationController;
use App\Http\Controllers\Api\V1\CatalogController;
use App\Http\Controllers\Api\V1\DeviceController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::get('/health', function (): JsonResponse {
        return response()->json([
            'status' => 'ok',
            'app' => config('app.name'),
            'version' => 'v1',
        ]);
    })->name('api.v1.health');

    // Public Catalog API (Guest-visible, API Resources, no raw storage paths)
    Route::get('/books', [CatalogController::class, 'books'])->name('api.v1.books.index');
    Route::get('/books/{slug}', [CatalogController::class, 'book'])->name('api.v1.books.show');
    Route::get('/search', [CatalogController::class, 'search'])->name('api.v1.search');
    Route::get('/categories', [CatalogController::class, 'categories'])->name('api.v1.categories.index');
    Route::get('/authors/{slug}', [CatalogController::class, 'author'])->name('api.v1.authors.show');

    Route::prefix('auth')->group(function (): void {
        Route::post('/otp', [AuthController::class, 'requestOtp'])
            ->middleware('throttle:otp')
            ->name('api.v1.auth.otp');

        Route::post('/otp/verify', [AuthController::class, 'verifyOtp'])
            ->middleware('throttle:otp-verify')
            ->name('api.v1.auth.otp.verify');

        Route::post('/login', [AuthController::class, 'login'])
            ->middleware('throttle:auth')
            ->name('api.v1.auth.login');

        Route::post('/register', [AuthController::class, 'register'])
            ->middleware('throttle:auth')
            ->name('api.v1.auth.register');
    });

    Route::middleware(['auth:sanctum', 'account.active'])->group(function (): void {
        Route::post('/auth/logout', [AuthController::class, 'logout'])
            ->name('api.v1.auth.logout');

        Route::get('/me', function (Request $request): JsonResponse {
            $user = $request->user();

            return response()->json([
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'locale' => $user->locale,
                'plan' => $user->plan,
                'status' => $user->status,
                'roles' => $user->getRoleNames()->values(),
            ]);
        })->name('api.v1.me');

        Route::get('/me/devices', [DeviceController::class, 'index'])
            ->name('api.v1.me.devices.index');

        Route::delete('/me/devices/{device}', [DeviceController::class, 'destroy'])
            ->name('api.v1.me.devices.destroy');

        Route::post('/author/apply', [AuthorApplicationController::class, 'store'])
            ->name('api.v1.author.apply');
    });
});
