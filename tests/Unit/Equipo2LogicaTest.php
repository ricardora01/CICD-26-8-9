<?php

namespace Tests\Unit;

use App\Services\Equipo2\CotizadorEnvios;
use PHPUnit\Framework\TestCase;

/**
 * Equipo 2 - Pruebas unitarias de la lógica del cotizador (sin HTTP).
 *
 * Cada integrante agrega sus métodos DENTRO de su sección.
 * No borrar ni modificar pruebas de otros integrantes.
 */
class Equipo2LogicaTest extends TestCase
{
    private CotizadorEnvios $cotizador;

    protected function setUp(): void
    {
        parent::setUp();
        $this->cotizador = new CotizadorEnvios;
    }

    /**
     * Crea un paquete. Por defecto: 2 kg y 30x20x10 cm (peso volumétrico 1.2 kg).
     *
     * @return array{peso_kg: float, largo_cm: float, ancho_cm: float, alto_cm: float}
     */
    private function paquete(float $peso = 2.0, float $largo = 30.0, float $ancho = 20.0, float $alto = 10.0): array
    {
        return ['peso_kg' => $peso, 'largo_cm' => $largo, 'ancho_cm' => $ancho, 'alto_cm' => $alto];
    }

    // =====================================================================
    // Líder - Uso correcto y cálculos
    // =====================================================================

    public function test_cotiza_un_paquete_local_estandar_con_iva(): void
    {
        $resultado = $this->cotizador->cotizar('local', 'estandar', [$this->paquete()]);

        // 2 kg cobrables x $15.00 = $30.00; IVA 16% = $4.80
        $this->assertSame(30.0, $resultado['subtotal']);
        $this->assertSame(4.8, $resultado['iva']);
        $this->assertSame(34.8, $resultado['total']);
        $this->assertSame('MXN', $resultado['moneda']);
    }

    // =====================================================================
    // Integrante 2 - Valores límite
    // =====================================================================

    // =====================================================================
    // Integrante 3 - Entradas inválidas
    // =====================================================================

    // =====================================================================
    // Integrante 4 - Reglas de negocio y abuso
    // =====================================================================

    // =====================================================================
    // Integrante 5 - Robustez y manejo de errores
    // =====================================================================
}
