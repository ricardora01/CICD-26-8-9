<?php

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;

class RespuestaApi
{
    public static function exito(mixed $datos): JsonResponse
    {
        return response()->json([
            'exito' => true,
            'datos' => $datos,
        ]);
    }

    public static function error(string $mensaje, int $codigo): JsonResponse
    {
        return response()->json([
            'exito' => false,
            'mensaje' => $mensaje,
        ], $codigo);
    }
}
