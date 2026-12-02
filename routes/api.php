<?php

use App\Http\Controllers\Equipo5Controller;
use App\Http\Controllers\Equipo04Controller;
use App\Http\Controllers\Equipo2Controller;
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

<<<<<<< HEAD
Route::post('/equipo-5/geometria/calcular', [
    Equipo5Controller::class,
    'calcular',
]);
=======
Route::post('/equipo-4/cotizar', [
    Equipo04Controller::class,
    'cotizar',
]);

// Equipo 2 - Cotizador de envíos
Route::post('/equipo-2/cotizar-envio', [Equipo2Controller::class, 'cotizarEnvio']);
>>>>>>> d180e43468cb0965631411acc023888809c324e1
