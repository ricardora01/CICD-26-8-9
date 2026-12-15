<?php

namespace App\Http\Controllers;

use App\Exceptions\SinDisponibilidadException;
use App\Http\Requests\CotizarRequest;
use App\Http\Responses\RespuestaApi;
use App\Services\ServicioCotizador;
use Illuminate\Http\JsonResponse;
use InvalidArgumentException;

class Equipo04Controller extends Controller
{
    public function __construct(private ServicioCotizador $cotizador) {}

    public function cotizar(CotizarRequest $request): JsonResponse
    {
        try {
            $resultado = $this->cotizador->cotizar($request->datosCotizacion());
        } catch (SinDisponibilidadException $e) {
            return RespuestaApi::error($e->getMessage(), 409);
        } catch (InvalidArgumentException $e) {
            return RespuestaApi::error($e->getMessage(), 422);
        }

        return RespuestaApi::exito($resultado);
    }
}
