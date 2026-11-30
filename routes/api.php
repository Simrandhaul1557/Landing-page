<?php

use App\Http\Controllers\BusinessController;
use App\Http\Controllers\FactController;
use App\Http\Controllers\QuestionController;
use App\Http\Controllers\SectionController;
use App\Http\Controllers\SiteController;
use App\Http\Controllers\SourceController;
use App\Http\Controllers\StatusController;
use Illuminate\Support\Facades\Route;

Route::get('/status', [StatusController::class, 'show']);
Route::get('/dashboard', [BusinessController::class, 'index']);

Route::post('/businesses', [BusinessController::class, 'store']);
Route::get('/businesses/{business}', [BusinessController::class, 'show']);
Route::delete('/businesses/{business}', [BusinessController::class, 'destroy']);
Route::post('/businesses/{business}/research', [BusinessController::class, 'research']);

Route::post('/businesses/{business}/sources', [SourceController::class, 'store']);
Route::post('/businesses/{business}/files', [SourceController::class, 'upload']);
Route::delete('/businesses/{business}/sources/{source}', [SourceController::class, 'destroy']);

Route::post('/businesses/{business}/facts', [FactController::class, 'store']);
Route::post('/businesses/{business}/facts/choose', [FactController::class, 'choose']);

Route::post('/businesses/{business}/questions/{question}', [QuestionController::class, 'answer']);

Route::post('/sites', [SiteController::class, 'store']);
Route::get('/sites/{site}', [SiteController::class, 'show']);
Route::patch('/sites/{site}', [SiteController::class, 'update']);
Route::post('/sites/{site}/publish', [SiteController::class, 'publish']);
Route::post('/sites/{site}/unpublish', [SiteController::class, 'unpublish']);
Route::post('/sites/{site}/regenerate', [SiteController::class, 'regenerate']);

Route::post('/sites/{site}/sections', [SectionController::class, 'store']);
Route::patch('/sites/{site}/sections/{section}', [SectionController::class, 'update']);
Route::delete('/sites/{site}/sections/{section}', [SectionController::class, 'destroy']);
Route::post('/sites/{site}/sections/{section}/regenerate', [SectionController::class, 'regenerate']);
Route::post('/sites/{site}/sections/{section}/move', [SectionController::class, 'move']);
