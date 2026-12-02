<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

class Equipo5Controller extends Controller
{
    public function calcular(Request $request): JsonResponse
    {
        try {
            $resultado = $this->resolver($request->all());

            return response()->json([
                'exito' => true,
                'figura' => $resultado['figura'],
                'resultado' => $resultado['resultado'],
            ], 200);
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'exito' => false,
                'mensaje' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * @param  array<array-key, mixed>  $datos
     * @return array{figura: string, resultado: array<string, float>}
     */
    public function resolver(array $datos): array
    {
        $figura = $datos['figura'] ?? null;

        if (! is_string($figura)) {
            throw new InvalidArgumentException(
                'Debe proporcionar una figura valida.'
            );
        }

        $resultado = match ($figura) {
            'circulo' => $this->circulo(
                $this->dimension($datos, 'radio')
            ),

            'rectangulo' => $this->rectangulo(
                $this->dimension($datos, 'base'),
                $this->dimension($datos, 'altura')
            ),

            'triangulo' => $this->triangulo(
                $this->dimension($datos, 'lado1'),
                $this->dimension($datos, 'lado2'),
                $this->dimension($datos, 'lado3')
            ),

            'cubo' => $this->cubo(
                $this->dimension($datos, 'lado')
            ),

            'esfera' => $this->esfera(
                $this->dimension($datos, 'radio')
            ),

            'cilindro' => $this->cilindro(
                $this->dimension($datos, 'radio'),
                $this->dimension($datos, 'altura')
            ),

            'cono' => $this->cono(
                $this->dimension($datos, 'radio'),
                $this->dimension($datos, 'altura')
            ),

            default => throw new InvalidArgumentException(
                'Figura geometrica no permitida.'
            ),
        };

        return [
            'figura' => $figura,
            'resultado' => array_map(
                static fn (float $valor): float => round($valor, 4),
                $resultado
            ),
        ];
    }

    /**
     * @param  array<array-key, mixed>  $datos
     */
    private function dimension(array $datos, string $campo): float
    {
        $valor = $datos[$campo] ?? null;

        if (! is_int($valor) && ! is_float($valor)) {
            throw new InvalidArgumentException(
                "El campo {$campo} debe ser numerico."
            );
        }

        if (! is_finite((float) $valor)
            || $valor < 0.1
            || $valor > 10000) {
            throw new InvalidArgumentException(
                "El campo {$campo} debe estar entre 0.1 y 10000."
            );
        }

        return (float) $valor;
    }

    /** @return array<string, float> */
    private function circulo(float $radio): array
    {
        return [
            'area' => M_PI * $radio ** 2,
            'perimetro' => 2 * M_PI * $radio,
        ];
    }

    /** @return array<string, float> */
    private function rectangulo(float $base, float $altura): array
    {
        return [
            'area' => $base * $altura,
            'perimetro' => 2 * ($base + $altura),
        ];
    }

    /** @return array<string, float> */
    private function triangulo(float $a, float $b, float $c): array
    {
        if ($a + $b <= $c
            || $a + $c <= $b
            || $b + $c <= $a) {
            throw new InvalidArgumentException(
                'Los lados no forman un triangulo valido.'
            );
        }

        $perimetro = $a + $b + $c;
        $s = $perimetro / 2;

        return [
            'area' => sqrt(max(
                0.0,
                $s * ($s - $a) * ($s - $b) * ($s - $c)
            )),
            'perimetro' => $perimetro,
        ];
    }

    /** @return array<string, float> */
    private function cubo(float $lado): array
    {
        return [
            'volumen' => $lado ** 3,
            'area_superficial' => 6 * $lado ** 2,
        ];
    }

    /** @return array<string, float> */
    private function esfera(float $radio): array
    {
        return [
            'volumen' => (4 / 3) * M_PI * $radio ** 3,
            'area_superficial' => 4 * M_PI * $radio ** 2,
        ];
    }

    /** @return array<string, float> */
    private function cilindro(float $radio, float $altura): array
    {
        return [
            'volumen' => M_PI * $radio ** 2 * $altura,
            'area_superficial' => 2 * M_PI * $radio
                * ($radio + $altura),
        ];
    }

    /** @return array<string, float> */
    private function cono(float $radio, float $altura): array
    {
        $generatriz = sqrt($radio ** 2 + $altura ** 2);

        return [
            'volumen' => (M_PI * $radio ** 2 * $altura) / 3,
            'area_superficial' => M_PI * $radio
                * ($radio + $generatriz),
        ];
    }
}
