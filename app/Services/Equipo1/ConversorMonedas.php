<?php

namespace App\Services\Equipo1;

use InvalidArgumentException;

class ConversorMonedas
{
    /** @var list<string> */
    public const MONEDAS = ['MXN', 'USD', 'EUR'];

    /**
     * @var array<string, int>
     */
    public const TASAS_EN_CENTAVOS_MXN = [
        'MXN' => 100,
        'USD' => 1850,
        'EUR' => 2000,
    ];

    public const COMISION_MILESIMAS = 15;

    public const COMISION_MINIMA_CENTAVOS_MXN = 1000;

    public const COMISION_MAXIMA_CENTAVOS_MXN = 50000;

    public const LIMITE_OPERACION_CENTAVOS_MXN = 10000000;

    public function esMonedaSoportada(string $moneda): bool
    {
        return in_array($moneda, self::MONEDAS, true);
    }

    public function tasa(string $origen, string $destino): float
    {
        return $this->tasaEnCentavosMxn($origen) / $this->tasaEnCentavosMxn($destino);
    }

    public function aCentavosMxn(int $centavos, string $moneda): int
    {
        return (int) round($centavos * $this->tasaEnCentavosMxn($moneda) / 100);
    }

    public function desdeCentavosMxn(int $centavosMxn, string $moneda): int
    {
        return (int) round($centavosMxn * 100 / $this->tasaEnCentavosMxn($moneda));
    }

    public function calcularComision(int $montoCentavos, string $moneda): int
    {
        $porcentual = (int) round($montoCentavos * self::COMISION_MILESIMAS / 1000);
        $minima = $this->desdeCentavosMxn(self::COMISION_MINIMA_CENTAVOS_MXN, $moneda);
        $maxima = $this->desdeCentavosMxn(self::COMISION_MAXIMA_CENTAVOS_MXN, $moneda);

        return max($minima, min($maxima, $porcentual));
    }

    /**
     * @return array{origen: string, destino: string, monto: string, tasa: string, comision: string, monto_neto: string, monto_convertido: string}
     *
     * @throws InvalidArgumentException
     * @throws ConversionRechazadaException
     */
    public function convertir(int $montoCentavos, string $origen, string $destino): array
    {
        if ($montoCentavos <= 0) {
            throw new InvalidArgumentException('El monto debe ser mayor que cero.');
        }

        $this->tasaEnCentavosMxn($origen);
        $this->tasaEnCentavosMxn($destino);

        if ($origen === $destino) {
            throw new ConversionRechazadaException(
                ConversionRechazadaException::MISMA_MONEDA,
                'La moneda de origen y la de destino deben ser distintas.',
            );
        }

        if ($this->aCentavosMxn($montoCentavos, $origen) > self::LIMITE_OPERACION_CENTAVOS_MXN) {
            throw new ConversionRechazadaException(
                ConversionRechazadaException::LIMITE_EXCEDIDO,
                'La operación supera el límite de 100,000.00 MXN o su equivalente.',
            );
        }

        $comision = $this->calcularComision($montoCentavos, $origen);
        $neto = $montoCentavos - $comision;

        $convertido = $neto > 0
            ? (int) round($neto * $this->tasaEnCentavosMxn($origen) / $this->tasaEnCentavosMxn($destino))
            : 0;

        if ($convertido < 1) {
            throw new ConversionRechazadaException(
                ConversionRechazadaException::MONTO_INSUFICIENTE,
                'El monto no alcanza para cubrir la comisión de la operación.',
            );
        }

        return [
            'origen' => $origen,
            'destino' => $destino,
            'monto' => $this->formatearCentavos($montoCentavos),
            'tasa' => number_format($this->tasa($origen, $destino), 6, '.', ''),
            'comision' => $this->formatearCentavos($comision),
            'monto_neto' => $this->formatearCentavos($neto),
            'monto_convertido' => $this->formatearCentavos($convertido),
        ];
    }

    public function formatearCentavos(int $centavos): string
    {
        $signo = $centavos < 0 ? '-' : '';
        $absoluto = abs($centavos);

        return sprintf('%s%d.%02d', $signo, intdiv($absoluto, 100), $absoluto % 100);
    }

    private function tasaEnCentavosMxn(string $moneda): int
    {
        if (! isset(self::TASAS_EN_CENTAVOS_MXN[$moneda])) {
            throw new InvalidArgumentException('Moneda no soportada.');
        }

        return self::TASAS_EN_CENTAVOS_MXN[$moneda];
    }
}
