<?php

use App\Http\Controllers\ApmTestController;
use App\Http\Controllers\ProductController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', function () {
    return view('welcome');
});

Route::resource('products', ProductController::class);

Route::prefix('apm')->group(function () {
    Route::get('/', [ApmTestController::class, 'index']);
    Route::get('/exceptions/{type}', [ApmTestController::class, 'exception']);
    Route::get('/errors/{type}', [ApmTestController::class, 'error']);
    Route::get('/http-failure/{code}', [ApmTestController::class, 'httpFailure']);
    Route::get('/transactions/{speed}', [ApmTestController::class, 'transaction']);
    Route::get('/database/{type}', [ApmTestController::class, 'database']);
    Route::get('/external/{type}', [ApmTestController::class, 'external']);
    Route::get('/trace/full', [ApmTestController::class, 'fullTrace']);
    Route::get('/trace/slow-with-error', [ApmTestController::class, 'slowWithError']);
});
