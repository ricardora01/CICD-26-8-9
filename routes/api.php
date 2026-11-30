<?php

use App\Http\Controllers\Equipo1Controller;
use App\Http\Controllers\OperationsController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::get('/generate-password', [
    OperationsController::class,
    'generate',
]);

Route::prefix('equipo-1')->group(function () {
    Route::get('/tasas', [Equipo1Controller::class, 'tasas']);
    Route::post('/convertir', [Equipo1Controller::class, 'convertir']);
});
