<?php

use App\Http\Controllers\PublicSiteController;
use Illuminate\Support\Facades\Route;

// Public marketing page: no auth, one call to action.
Route::get('/', fn () => view('landing'));

// The app itself (a small React SPA).
Route::get('/start', fn () => view('app'))->name('start');
Route::get('/new', fn () => view('app'));
Route::get('/dashboard', fn () => view('app'));
Route::get('/business/{business}', fn () => view('app'));
Route::get('/sites/{site}', fn () => view('app'));

Route::get('/s/{slug}', [PublicSiteController::class, 'show'])->name('site.public');
Route::get('/preview/{site}', [PublicSiteController::class, 'preview'])->name('site.preview');
