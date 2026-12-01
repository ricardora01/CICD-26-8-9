<?php

use App\Http\Controllers\Equipo04Controller;
use App\Http\Controllers\Equipo2Controller;
use App\Http\Controllers\Equipo3Controller;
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

Route::post('/url-analysis', [
    Equipo3Controller::class,
    'analyze',
]);
Route::post('/equipo-4/cotizar', [
    Equipo04Controller::class,
    'cotizar',
]);

// Equipo 2 - Cotizador de envíos
Route::post('/equipo-2/cotizar-envio', [Equipo2Controller::class, 'cotizarEnvio']);
