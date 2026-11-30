<?php

namespace App\Services\Equipo1;

use RuntimeException;

class ConversionRechazadaException extends RuntimeException
{
    public const MISMA_MONEDA = 'MISMA_MONEDA';

    public const LIMITE_EXCEDIDO = 'LIMITE_EXCEDIDO';

    public const MONTO_INSUFICIENTE = 'MONTO_INSUFICIENTE';

    public function __construct(
        private readonly string $codigo,
        string $mensaje,
    ) {
        parent::__construct($mensaje);
    }

    public function codigo(): string
    {
        return $this->codigo;
    }
}
