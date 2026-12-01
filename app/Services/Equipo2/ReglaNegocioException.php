<?php

namespace App\Services\Equipo2;

use RuntimeException;

/**
 * Se lanza cuando los datos tienen el formato correcto pero
 * incumplen una regla de negocio del cotizador (Equipo 2).
 */
final class ReglaNegocioException extends RuntimeException {}
