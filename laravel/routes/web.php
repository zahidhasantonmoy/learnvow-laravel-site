<?php

use App\Http\Controllers\LocaleController;
use Illuminate\Support\Facades\Route;

Route::post('/locale', [LocaleController::class, 'switch'])
    ->name('locale.switch');

Route::get('/', function () {
    return view('welcome');
})->name('home');

Route::get('/{locale}', function () {
    return view('welcome');
})->whereIn('locale', ['en', 'bn'])->name('home.localized');
