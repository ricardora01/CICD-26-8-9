<?php

namespace App\Http\Controllers;

use App\Http\Requests\Equipo2CotizarEnvioRequest;
use App\Services\Equipo2\CotizadorEnvios;
use App\Services\Equipo2\ReglaNegocioException;
use Illuminate\Http\JsonResponse;
use InvalidArgumentException;
use Throwable;

/**
 * Equipo 2 - API pública del cotizador de envíos.
 *
 * POST /api/equipo-2/cotizar-envio
 * Documentación completa en docs/equipo-2.md
 */
class Equipo2Controller extends Controller
{
    public function __construct(private readonly CotizadorEnvios $cotizador) {}

    public function cotizarEnvio(Equipo2CotizarEnvioRequest $request): JsonResponse
    {
        $paquetes = [];
        foreach ((array) $request->validated('paquetes') as $paquete) {
            $paquete = (array) $paquete;
            $paquetes[] = [
                'peso_kg' => (float) $paquete['peso_kg'],
                'largo_cm' => (float) $paquete['largo_cm'],
                'ancho_cm' => (float) $paquete['ancho_cm'],
                'alto_cm' => (float) $paquete['alto_cm'],
            ];
        }

        $cupon = $request->filled('cupon') ? $request->string('cupon')->toString() : null;

        try {
            $resultado = $this->cotizador->cotizar(
                $request->string('zona')->toString(),
                $request->string('servicio')->toString(),
                $paquetes,
                $cupon,
            );
        } catch (ReglaNegocioException $e) {
            return $this->error('REGLA_NEGOCIO', $e->getMessage(), 422);
        } catch (InvalidArgumentException $e) {
            return $this->error('VALIDACION', $e->getMessage(), 422);
        } catch (Throwable $e) {
            // Se registra internamente, pero al cliente nunca se le muestra el detalle.
            report($e);

            return $this->error('ERROR_INTERNO', 'No fue posible procesar la cotización.', 500);
        }

        // JSON_PRESERVE_ZERO_FRACTION: los montos salen siempre como decimal (30.0, no 30).
        return response()->json([
            'success' => true,
            'data' => $resultado,
        ], 200, [], JSON_PRESERVE_ZERO_FRACTION);
    }

    private function error(string $codigo, string $mensaje, int $status): JsonResponse
    {
        return response()->json([
            'success' => false,
            'error' => [
                'codigo' => $codigo,
                'mensaje' => $mensaje,
            ],
        ], $status);
    }
}
