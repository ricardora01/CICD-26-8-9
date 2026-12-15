<?php

namespace Tests\Unit;

use App\Services\Equipo2\CotizadorEnvios;
use App\Services\Equipo2\ReglaNegocioException;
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

    public function test_cobra_por_peso_volumetrico_cuando_supera_al_real(): void
    {
        // 50x40x30 / 5000 = 12 kg volumétricos contra 1 kg real
        $resultado = $this->cotizador->cotizar('nacional', 'estandar', [$this->paquete(1.0, 50.0, 40.0, 30.0)]);

        $this->assertSame(12.0, $resultado['paquetes'][0]['peso_volumetrico_kg']);
        $this->assertSame(12.0, $resultado['paquetes'][0]['peso_cobrable_kg']);
        // 12 kg x $40.00 = $480.00
        $this->assertSame(480.0, $resultado['subtotal']);
    }

    public function test_cobra_por_peso_real_cuando_supera_al_volumetrico(): void
    {
        $this->assertSame(5.0, $this->cotizador->pesoCobrable(5.0, 1.2));
    }

    public function test_aplica_multiplicador_de_cada_servicio(): void
    {
        // 2 kg en zona regional ($25.00/kg = 5000 centavos base)
        $this->assertSame(5000, $this->cotizador->costoPaqueteCentavos(2.0, 'regional', 'estandar'));
        $this->assertSame(7500, $this->cotizador->costoPaqueteCentavos(2.0, 'regional', 'express'));
        $this->assertSame(10000, $this->cotizador->costoPaqueteCentavos(2.0, 'regional', 'dia_siguiente'));
    }

    public function test_aplica_tarifa_distinta_por_zona(): void
    {
        $this->assertSame(1500, $this->cotizador->costoPaqueteCentavos(1.0, 'local', 'estandar'));
        $this->assertSame(2500, $this->cotizador->costoPaqueteCentavos(1.0, 'regional', 'estandar'));
        $this->assertSame(4000, $this->cotizador->costoPaqueteCentavos(1.0, 'nacional', 'estandar'));
        $this->assertSame(6000, $this->cotizador->costoPaqueteCentavos(1.0, 'extendida', 'estandar'));
    }

    public function test_suma_el_costo_de_varios_paquetes(): void
    {
        $resultado = $this->cotizador->cotizar('local', 'estandar', [
            $this->paquete(2.0),
            $this->paquete(3.0),
        ]);

        // $30.00 + $45.00 = $75.00; IVA $12.00; total $87.00
        $this->assertCount(2, $resultado['paquetes']);
        $this->assertSame([1, 2], array_column($resultado['paquetes'], 'indice'));
        $this->assertSame(75.0, $resultado['subtotal']);
        $this->assertSame(87.0, $resultado['total']);
    }

    public function test_el_cupon_se_descuenta_antes_de_calcular_el_iva(): void
    {
        $resultado = $this->cotizador->cotizar('local', 'estandar', [$this->paquete()], 'ENVIO10');

        // $30.00 - 10% = $27.00; IVA sobre $27.00 = $4.32; total $31.32
        $this->assertSame(10, $resultado['descuento_porcentaje']);
        $this->assertSame(3.0, $resultado['descuento']);
        $this->assertSame(4.32, $resultado['iva']);
        $this->assertSame(31.32, $resultado['total']);
    }

    // =====================================================================
    // Integrante 2 - Valores límite y precisión de cálculos
    // =====================================================================

    public function test_express_acepta_exactamente_30_kg(): void
    {
        // El límite de express es 30 kg: justo 30 sí se acepta.
        $resultado = $this->cotizador->cotizar('local', 'express', [$this->paquete(30.0)]);

        // 30 kg x $15.00 x 1.5 = $675.00
        $this->assertSame(30.0, $resultado['paquetes'][0]['peso_cobrable_kg']);
        $this->assertSame(675.0, $resultado['subtotal']);
    }

    public function test_acepta_exactamente_cinco_paquetes(): void
    {
        // El máximo son 5 paquetes: con 5 justos funciona.
        $resultado = $this->cotizador->cotizar('local', 'estandar', array_fill(0, 5, $this->paquete()));

        $this->assertCount(5, $resultado['paquetes']);
        $this->assertSame([1, 2, 3, 4, 5], array_column($resultado['paquetes'], 'indice'));
    }

    public function test_rechaza_seis_paquetes(): void
    {
        // Uno más del máximo ya no se permite.
        $this->expectException(\InvalidArgumentException::class);

        $this->cotizador->cotizar('local', 'estandar', array_fill(0, 6, $this->paquete()));
    }

    public function test_acepta_peso_minimo_en_caja_minima(): void
    {
        // El paquete más ligero (0.1 kg) y más pequeño (1x1x1 cm) permitido.
        $resultado = $this->cotizador->cotizar('local', 'estandar', [$this->paquete(0.1, 1.0, 1.0, 1.0)]);

        // 0.1 kg x $15.00 = $1.50
        $this->assertSame(0.1, $resultado['paquetes'][0]['peso_cobrable_kg']);
        $this->assertSame(1.5, $resultado['subtotal']);
    }

    public function test_redondea_el_peso_volumetrico_a_dos_decimales(): void
    {
        // 5x5x2 / 5000 = 0.01 y 1x1x1 / 5000 = 0.0002, que redondeado es 0.0
        $this->assertSame(0.01, $this->cotizador->pesoVolumetrico(5.0, 5.0, 2.0));
        $this->assertSame(0.0, $this->cotizador->pesoVolumetrico(1.0, 1.0, 1.0));
    }

    public function test_los_montos_tienen_maximo_dos_decimales_y_el_total_cuadra(): void
    {
        // Con pesos y medidas "raros", ningún monto debe salir con más de 2 decimales.
        $resultado = $this->cotizador->cotizar('nacional', 'express', [
            $this->paquete(1.37, 33.0, 21.0, 17.0),
            $this->paquete(2.91),
        ], 'ENVIO10');

        foreach (['subtotal', 'descuento', 'iva', 'total'] as $campo) {
            $this->assertSame(round($resultado[$campo], 2), $resultado[$campo], "El campo {$campo} tiene más de 2 decimales");
        }

        // El total es exactamente subtotal - descuento + IVA.
        $this->assertSame(
            round($resultado['subtotal'] - $resultado['descuento'] + $resultado['iva'], 2),
            $resultado['total']
        );
    }

    public function test_la_misma_cotizacion_da_siempre_el_mismo_resultado(): void
    {
        // Cotizar dos veces lo mismo debe dar exactamente lo mismo.
        $paquetes = [$this->paquete(1.37, 33.0, 21.0, 17.0), $this->paquete(2.91)];

        $primera = $this->cotizador->cotizar('nacional', 'express', $paquetes, 'ENVIO10');
        $segunda = $this->cotizador->cotizar('nacional', 'express', $paquetes, 'ENVIO10');

        $this->assertSame($primera, $segunda);
    }

    // =====================================================================
    // Integrante 3 - Entradas inválidas y tipos de datos
    // =====================================================================

    public function test_la_clase_rechaza_una_zona_inexistente(): void
    {
        // Aunque alguien se salte la API, la clase no acepta zonas que no existen.
        $this->expectException(\InvalidArgumentException::class);

        $this->cotizador->cotizar('luna', 'estandar', [$this->paquete()]);
    }

    public function test_la_clase_rechaza_un_servicio_inexistente(): void
    {
        // Tampoco acepta servicios que no existen.
        $this->expectException(\InvalidArgumentException::class);

        $this->cotizador->cotizar('local', 'urgente', [$this->paquete()]);
    }

    public function test_la_clase_rechaza_un_peso_negativo(): void
    {
        // Un paquete con peso negativo no tiene sentido.
        $this->expectException(\InvalidArgumentException::class);

        $this->cotizador->cotizar('local', 'estandar', [$this->paquete(-1.0)]);
    }

    // =====================================================================
    // Integrante 4 - Reglas de negocio, abuso y manejo de errores
    // =====================================================================

    public function test_lanza_excepcion_de_regla_con_dia_siguiente_en_extendida(): void
    {
        $this->expectException(ReglaNegocioException::class);

        $this->cotizador->cotizar('extendida', 'dia_siguiente', [$this->paquete()]);
    }

    public function test_express_lanza_excepcion_con_mas_de_30_kg_cobrables(): void
    {
        $this->expectException(ReglaNegocioException::class);

        $this->cotizador->cotizar('local', 'express', [$this->paquete(30.5)]);
    }

    public function test_express_lanza_excepcion_cuando_el_peso_volumetrico_supera_30_kg(): void
    {
        $this->expectException(ReglaNegocioException::class);

        $this->cotizador->cotizar('local', 'express', [$this->paquete(1.0, 100.0, 100.0, 20.0)]);
    }

    public function test_cupon_inexistente_lanza_excepcion_de_regla(): void
    {
        $this->expectException(ReglaNegocioException::class);

        $this->cotizador->cotizar('local', 'estandar', [$this->paquete()], 'NOEXISTE');
    }
}
