<?php

namespace App\Services;

use App\Support\CatalogoHospedaje;
use DateTimeImmutable;
use InvalidArgumentException;

class ServicioPrecio
{
    private const RECARGO_TEMPORADA_ALTA = 0.25;

    private const IVA = 0.16;

    /**
     * @param  array{id: string, ubicacion: string, tipo: string}  $habitacion
     * @return array<string, mixed>
     */
    public function calcular(array $habitacion, string $entrada, string $salida): array
    {
        $catalogoTipo = CatalogoHospedaje::TIPOS[$habitacion['tipo']] ?? null;
        $multiplicador = CatalogoHospedaje::UBICACIONES[$habitacion['ubicacion']] ?? null;

        if ($catalogoTipo === null || $multiplicador === null || ! $this->habitacionExiste($habitacion)) {
            throw new InvalidArgumentException('La habitación no existe en el catálogo.');
        }

        $fechaEntrada = $this->parsearFecha($entrada);
        $fechaSalida = $this->parsearFecha($salida);

        if ($fechaSalida <= $fechaEntrada) {
            throw new InvalidArgumentException('La salida debe ser posterior a la entrada.');
        }

        $noches = $fechaEntrada->diff($fechaSalida)->days;

        if ($noches < 1 || $noches > 30) {
            throw new InvalidArgumentException('La estancia debe ser de entre 1 y 30 noches.');
        }

        $nochesTemporadaAlta = $this->contarNochesTemporadaAlta($fechaEntrada, $noches);

        if ($nochesTemporadaAlta > 0 && $noches < 2) {
            throw new InvalidArgumentException('La temporada alta requiere una estancia mínima de 2 noches.');
        }

        $tarifaPorNoche = round($catalogoTipo['tarifa'] * $multiplicador, 2);
        $recargo = round($tarifaPorNoche * self::RECARGO_TEMPORADA_ALTA * $nochesTemporadaAlta, 2);
        $importeAntesDescuento = ($tarifaPorNoche * $noches) + $recargo;

        $porcentajeDescuento = match (true) {
            $noches >= 10 => 0.10,
            $noches >= 5 => 0.05,
            default => 0.0,
        };

        $descuento = round($importeAntesDescuento * $porcentajeDescuento, 2);
        $subtotal = round($importeAntesDescuento - $descuento, 2);
        $iva = round($subtotal * self::IVA, 2);

        return [
            'noches' => $noches,
            'tarifa_por_noche' => $tarifaPorNoche,
            'recargo' => $recargo,
            'descuento' => $descuento,
            'subtotal' => $subtotal,
            'iva' => $iva,
            'total' => round($subtotal + $iva, 2),
        ];
    }

    /**
     * @param  array{id: string, ubicacion: string, tipo: string}  $habitacion
     */
    private function habitacionExiste(array $habitacion): bool
    {
        foreach (CatalogoHospedaje::habitaciones() as $registrada) {
            if ($registrada['id'] === $habitacion['id']
                && $registrada['ubicacion'] === $habitacion['ubicacion']
                && $registrada['tipo'] === $habitacion['tipo']) {
                return true;
            }
        }

        return false;
    }

    private function parsearFecha(string $fecha): DateTimeImmutable
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/D', $fecha) !== 1) {
            throw new InvalidArgumentException('Las fechas deben tener el formato YYYY-MM-DD y ser válidas.');
        }

        $fechaParseada = DateTimeImmutable::createFromFormat('!Y-m-d', $fecha);

        if ($fechaParseada === false || $fechaParseada->format('Y-m-d') !== $fecha) {
            throw new InvalidArgumentException('Las fechas deben tener el formato YYYY-MM-DD y ser válidas.');
        }

        return $fechaParseada;
    }

    private function contarNochesTemporadaAlta(DateTimeImmutable $entrada, int $noches): int
    {
        $nochesTemporadaAlta = 0;

        for ($noche = $entrada; $noche < $entrada->modify("+{$noches} days"); $noche = $noche->modify('+1 day')) {
            $mesDia = $noche->format('m-d');
            $esTemporadaAlta = in_array($noche->format('m'), ['07', '08'], true)
                || $mesDia >= '12-15'
                || $mesDia <= '01-05';

            if ($esTemporadaAlta) {
                $nochesTemporadaAlta++;
            }
        }

        return $nochesTemporadaAlta;
    }
}
