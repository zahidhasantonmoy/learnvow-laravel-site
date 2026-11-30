<?php

use App\Http\Controllers\Auth\WebAuthController;
use App\Http\Controllers\AuthorApplicationWebController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\ReaderWebController;
use App\Http\Controllers\SitemapController;
use Illuminate\Support\Facades\Route;

Route::get('/sitemap.xml', [SitemapController::class, 'index'])
    ->name('sitemap');

Route::post('/locale', [LocaleController::class, 'switch'])
    ->name('locale.switch');

Route::post('/locale/numerals', [LocaleController::class, 'toggleNumerals'])
    ->name('locale.numerals');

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

    Route::post('/authors/{slug}/follow', [CatalogController::class, 'toggleFollow'])
        ->name('author.follow');

    Route::get('/reader/{slug}/notebook', [ReaderWebController::class, 'notebook'])
        ->middleware('reader.headers')
        ->name('reader.notebook');
});

// Web Reader (noindex + strict CSP; blocked in robots.txt; streams sample or entitled chapters)
Route::get('/reader/{slug}', [ReaderWebController::class, 'show'])
    ->middleware('reader.headers')
    ->name('reader.show');

// Public Catalog (unprefixed default + localized /{locale}/...)
Route::get('/', [CatalogController::class, 'home'])->name('home');
Route::get('/books', [CatalogController::class, 'browse'])->name('books.index');
Route::get('/search', [CatalogController::class, 'browse'])->name('search');
Route::get('/categories/{slug}', [CatalogController::class, 'category'])->name('categories.show');
Route::get('/books/{slug}', [CatalogController::class, 'book'])->name('books.show');
Route::get('/authors/{slug}', [CatalogController::class, 'author'])->name('authors.show');

Route::prefix('{locale}')
    ->whereIn('locale', ['en', 'bn'])
    ->group(function (): void {
        Route::get('/', [CatalogController::class, 'home'])->name('home.localized');
        Route::get('/books', [CatalogController::class, 'browse'])->name('books.index.localized');
        Route::get('/search', [CatalogController::class, 'browse'])->name('search.localized');
        Route::get('/categories/{slug}', [CatalogController::class, 'category'])->name('categories.show.localized');
        Route::get('/books/{slug}', [CatalogController::class, 'book'])->name('books.show.localized');
        Route::get('/authors/{slug}', [CatalogController::class, 'author'])->name('authors.show.localized');
    });
