<?php

namespace App\Http\Controllers;

use App\Services\Equipo1\ConversionRechazadaException;
use App\Services\Equipo1\ConversorMonedas;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class Equipo1Controller extends Controller
{
    public function tasas(ConversorMonedas $conversor): JsonResponse
    {
        $tasas = [];

        foreach (ConversorMonedas::MONEDAS as $moneda) {
            $tasas[$moneda] = $conversor->formatearCentavos(ConversorMonedas::TASAS_EN_CENTAVOS_MXN[$moneda]);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'monedas' => ConversorMonedas::MONEDAS,
                'tasas_en_mxn' => $tasas,
                'comision' => [
                    'porcentaje' => number_format(ConversorMonedas::COMISION_MILESIMAS / 10, 1, '.', ''),
                    'minima_mxn' => $conversor->formatearCentavos(ConversorMonedas::COMISION_MINIMA_CENTAVOS_MXN),
                    'maxima_mxn' => $conversor->formatearCentavos(ConversorMonedas::COMISION_MAXIMA_CENTAVOS_MXN),
                ],
                'limite_operacion_mxn' => $conversor->formatearCentavos(ConversorMonedas::LIMITE_OPERACION_CENTAVOS_MXN),
            ],
        ]);
    }

    public function convertir(Request $request, ConversorMonedas $conversor): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'monto' => ['required', 'numeric', 'decimal:0,2', 'min:1', 'max:100000'],
            'origen' => ['required', 'string', Rule::in(ConversorMonedas::MONEDAS)],
            'destino' => ['required', 'string', Rule::in(ConversorMonedas::MONEDAS), 'different:origen'],
        ], [
            'monto.required' => 'El monto es obligatorio.',
            'monto.numeric' => 'El monto debe ser un número.',
            'monto.decimal' => 'El monto admite como máximo 2 decimales.',
            'monto.min' => 'El monto mínimo es 1.',
            'monto.max' => 'El monto máximo es 100000.',
            'origen.required' => 'La moneda de origen es obligatoria.',
            'origen.string' => 'La moneda de origen debe ser texto.',
            'origen.in' => 'La moneda de origen debe ser MXN, USD o EUR.',
            'destino.required' => 'La moneda de destino es obligatoria.',
            'destino.string' => 'La moneda de destino debe ser texto.',
            'destino.in' => 'La moneda de destino debe ser MXN, USD o EUR.',
            'destino.different' => 'La moneda de destino debe ser distinta a la de origen.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Los datos enviados no son válidos.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $montoCentavos = (int) round($request->float('monto') * 100);

        try {
            $resultado = $conversor->convertir(
                $montoCentavos,
                $request->string('origen')->toString(),
                $request->string('destino')->toString(),
            );
        } catch (ConversionRechazadaException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'code' => $e->codigo(),
            ], 422);
        }

        return response()->json([
            'success' => true,
            'data' => $resultado,
        ]);
    }
}
