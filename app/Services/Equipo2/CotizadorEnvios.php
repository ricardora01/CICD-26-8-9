<?php

namespace App\Services\Equipo2;

use InvalidArgumentException;

/**
 * Equipo 2 - Cotizador de envíos.
 *
 * Calcula el costo de enviar de 1 a 5 paquetes según la zona de destino
 * y el tipo de servicio. Toda la aritmética de dinero se hace en centavos
 * enteros para evitar errores de redondeo con decimales.
 */
class CotizadorEnvios
{
    public const ZONAS = ['local', 'regional', 'nacional', 'extendida'];

    public const SERVICIOS = ['estandar', 'express', 'dia_siguiente'];

    public const MIN_PAQUETES = 1;

    public const MAX_PAQUETES = 5;

    public const PESO_MIN_KG = 0.1;

    public const PESO_MAX_KG = 70.0;

    public const MEDIDA_MIN_CM = 1.0;

    public const MEDIDA_MAX_CM = 150.0;

    /** Peso cobrable máximo por paquete permitido en servicio express. */
    public const LIMITE_EXPRESS_KG = 30.0;

    /** Divisor estándar de paquetería para obtener el peso volumétrico. */
    public const DIVISOR_VOLUMETRICO = 5000;

    public const TASA_IVA = 0.16;

    /** Tarifa por kg cobrable, en centavos, según la zona. */
    public const TARIFA_KG_CENTAVOS = [
        'local' => 1500,
        'regional' => 2500,
        'nacional' => 4000,
        'extendida' => 6000,
    ];

    /** Multiplicador de la tarifa según el servicio. */
    public const MULTIPLICADOR_SERVICIO = [
        'estandar' => 1.0,
        'express' => 1.5,
        'dia_siguiente' => 2.0,
    ];

    /** Cupones válidos y su porcentaje de descuento. */
    public const CUPONES = [
        'ENVIO10' => 10,
    ];

    /**
     * @param  list<array{peso_kg: float, largo_cm: float, ancho_cm: float, alto_cm: float}>  $paquetes
     * @return array{
     *     zona: string,
     *     servicio: string,
     *     paquetes: list<array{indice: int, peso_real_kg: float, peso_volumetrico_kg: float, peso_cobrable_kg: float, costo: float}>,
     *     subtotal: float,
     *     cupon: string|null,
     *     descuento_porcentaje: int,
     *     descuento: float,
     *     iva: float,
     *     total: float,
     *     moneda: string
     * }
     *
     * @throws InvalidArgumentException si los datos no tienen el formato o rango esperado
     * @throws ReglaNegocioException si los datos incumplen una regla de negocio
     */
    public function cotizar(string $zona, string $servicio, array $paquetes, ?string $cupon = null): array
    {
        $this->validarEntrada($zona, $servicio, $paquetes);

        if ($servicio === 'dia_siguiente' && $zona === 'extendida') {
            throw new ReglaNegocioException('El servicio dia_siguiente no está disponible para la zona extendida.');
        }

        $porcentajeDescuento = $this->porcentajeCupon($cupon);

        $detalle = [];
        $subtotalCentavos = 0;

        foreach ($paquetes as $i => $paquete) {
            $volumetrico = $this->pesoVolumetrico($paquete['largo_cm'], $paquete['ancho_cm'], $paquete['alto_cm']);
            $cobrable = $this->pesoCobrable($paquete['peso_kg'], $volumetrico);

            if ($servicio === 'express' && $cobrable > self::LIMITE_EXPRESS_KG) {
                throw new ReglaNegocioException(sprintf(
                    'El paquete %d supera los %d kg cobrables permitidos en servicio express.',
                    $i + 1,
                    (int) self::LIMITE_EXPRESS_KG,
                ));
            }

            $costoCentavos = $this->costoPaqueteCentavos($cobrable, $zona, $servicio);
            $subtotalCentavos += $costoCentavos;

            $detalle[] = [
                'indice' => $i + 1,
                'peso_real_kg' => round($paquete['peso_kg'], 2),
                'peso_volumetrico_kg' => $volumetrico,
                'peso_cobrable_kg' => $cobrable,
                'costo' => $this->aPesos($costoCentavos),
            ];
        }

        $descuentoCentavos = intdiv($subtotalCentavos * $porcentajeDescuento, 100);
        $baseCentavos = $subtotalCentavos - $descuentoCentavos;
        $ivaCentavos = (int) round($baseCentavos * self::TASA_IVA);

        return [
            'zona' => $zona,
            'servicio' => $servicio,
            'paquetes' => $detalle,
            'subtotal' => $this->aPesos($subtotalCentavos),
            'cupon' => $porcentajeDescuento > 0 ? $cupon : null,
            'descuento_porcentaje' => $porcentajeDescuento,
            'descuento' => $this->aPesos($descuentoCentavos),
            'iva' => $this->aPesos($ivaCentavos),
            'total' => $this->aPesos($baseCentavos + $ivaCentavos),
            'moneda' => 'MXN',
        ];
    }

    /** Peso volumétrico en kg: largo x ancho x alto / 5000, a 2 decimales. */
    public function pesoVolumetrico(float $largoCm, float $anchoCm, float $altoCm): float
    {
        return round(($largoCm * $anchoCm * $altoCm) / self::DIVISOR_VOLUMETRICO, 2);
    }

    /** El peso que se cobra es el mayor entre el real y el volumétrico. */
    public function pesoCobrable(float $pesoRealKg, float $pesoVolumetricoKg): float
    {
        return round(max($pesoRealKg, $pesoVolumetricoKg), 2);
    }

    /** Costo de un paquete en centavos según su peso cobrable, la zona y el servicio. */
    public function costoPaqueteCentavos(float $pesoCobrableKg, string $zona, string $servicio): int
    {
        $tarifa = self::TARIFA_KG_CENTAVOS[$zona]
            ?? throw new InvalidArgumentException('La zona no es válida.');
        $multiplicador = self::MULTIPLICADOR_SERVICIO[$servicio]
            ?? throw new InvalidArgumentException('El servicio no es válido.');

        return (int) round($pesoCobrableKg * $tarifa * $multiplicador);
    }

    /**
     * Devuelve el porcentaje de descuento del cupón, o 0 si no se envió.
     *
     * @throws ReglaNegocioException si el cupón no existe
     */
    public function porcentajeCupon(?string $cupon): int
    {
        if ($cupon === null || $cupon === '') {
            return 0;
        }

        // No se repite el cupón recibido en el mensaje para no reflejar datos del cliente.
        return self::CUPONES[$cupon]
            ?? throw new ReglaNegocioException('El cupón no es válido.');
    }

    /**
     * Validación defensiva: la API ya valida antes, pero la clase no debe
     * confiar en que siempre la llame un controlador.
     *
     * @param  array<mixed>  $paquetes
     */
    private function validarEntrada(string $zona, string $servicio, array $paquetes): void
    {
        if (! in_array($zona, self::ZONAS, true)) {
            throw new InvalidArgumentException('La zona no es válida.');
        }

        if (! in_array($servicio, self::SERVICIOS, true)) {
            throw new InvalidArgumentException('El servicio no es válido.');
        }

        $total = count($paquetes);
        if ($total < self::MIN_PAQUETES || $total > self::MAX_PAQUETES) {
            throw new InvalidArgumentException(sprintf(
                'Se deben enviar entre %d y %d paquetes.',
                self::MIN_PAQUETES,
                self::MAX_PAQUETES,
            ));
        }

        foreach ($paquetes as $i => $paquete) {
            if (! is_array($paquete)) {
                throw new InvalidArgumentException(sprintf('El paquete %d no tiene un formato válido.', (int) $i + 1));
            }

            $this->validarRango($paquete, 'peso_kg', self::PESO_MIN_KG, self::PESO_MAX_KG, (int) $i + 1);
            foreach (['largo_cm', 'ancho_cm', 'alto_cm'] as $medida) {
                $this->validarRango($paquete, $medida, self::MEDIDA_MIN_CM, self::MEDIDA_MAX_CM, (int) $i + 1);
            }
        }
    }

    /**
     * @param  array<mixed>  $paquete
     */
    private function validarRango(array $paquete, string $campo, float $min, float $max, int $numero): void
    {
        $valor = $paquete[$campo] ?? null;

        if (! is_int($valor) && ! is_float($valor)) {
            throw new InvalidArgumentException(sprintf('El campo %s del paquete %d debe ser numérico.', $campo, $numero));
        }

        if ($valor < $min || $valor > $max) {
            throw new InvalidArgumentException(sprintf(
                'El campo %s del paquete %d debe estar entre %s y %s.',
                $campo,
                $numero,
                $min,
                $max,
            ));
        }
    }

    private function aPesos(int $centavos): float
    {
        return round($centavos / 100, 2);
    }
}
