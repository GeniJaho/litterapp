<?php

use App\Http\Controllers\Api\ListPhotosController;
use App\Http\Controllers\Api\LitterbotUrlController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

Route::middleware(['throttle:api'])->post('/litterbot/url', LitterbotUrlController::class);

Route::middleware(['auth:sanctum', 'throttle:api'])->get('/photos', ListPhotosController::class)->name('api.photos.index');
