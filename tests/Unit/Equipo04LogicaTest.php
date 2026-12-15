<?php

namespace Tests\Unit;

use App\Exceptions\SinDisponibilidadException;
use App\Services\ServicioAsignacion;
use App\Services\ServicioCotizador;
use App\Services\ServicioPrecio;
use PHPUnit\Framework\TestCase;

class Equipo04LogicaTest extends TestCase
{
    public function test_limite_salir_el_dia_que_otro_entra_es_valido(): void
    {
        // P-105 (playa familiar) está reservada 2026-12-10 a 2026-12-15.
        $r = (new ServicioAsignacion)->asignar('playa', '2026-12-15', '2026-12-17', 5, 0, 'familiar');

        $this->assertSame('P-105', $r['habitacion']['id']);
        $this->assertNull($r['aviso']);
    }

    public function test_limite_entrar_el_dia_que_otra_reserva_sale_es_valido(): void
    {
        $r = (new ServicioAsignacion)->asignar('playa', '2026-12-08', '2026-12-10', 5, 0, 'familiar');

        $this->assertSame('P-105', $r['habitacion']['id']);
    }

    public function test_limite_traslape_de_una_noche_ocupa_la_habitacion(): void
    {
        // 5 personas en playa solo caben en la familiar, que está ocupada esas noches.
        $this->expectException(SinDisponibilidadException::class);

        (new ServicioAsignacion)->asignar('playa', '2026-12-09', '2026-12-11', 5, 0, null);
    }

    public function test_limite_dos_adultos_y_un_nino_son_tres_personas_y_no_caben_en_sencilla(): void
    {
        // 2 + 0.5 = 2.5 -> redondea a 3 -> sencilla (cap. 2) no sirve.
        $r = (new ServicioAsignacion)->asignar('centro', '2026-11-01', '2026-11-03', 2, 1, 'sencilla');

        $this->assertSame('doble', $r['habitacion']['tipo']);
        $this->assertNotNull($r['aviso']);
    }

    public function test_limite_un_adulto_y_un_nino_son_dos_personas_caben_en_sencilla(): void
    {
        // 1 + 0.5 = 1.5 -> redondea a 2 -> cabe exacto en sencilla.
        $r = (new ServicioAsignacion)->asignar('centro', '2026-11-01', '2026-11-03', 1, 1, 'sencilla');

        $this->assertSame('sencilla', $r['habitacion']['tipo']);
        $this->assertNull($r['aviso']);
    }

    public function test_limite_seis_personas_caben_exacto_en_familiar(): void
    {
        $r = (new ServicioAsignacion)->asignar('centro', '2026-11-01', '2026-11-03', 6, 0, null);

        $this->assertSame('C-205', $r['habitacion']['id']);
    }

    public function test_limite_siete_personas_no_caben_en_ninguna_habitacion(): void
    {
        $this->expectException(SinDisponibilidadException::class);

        (new ServicioAsignacion)->asignar('centro', '2026-11-01', '2026-11-03', 7, 0, null);
    }

    public function test_sin_tipo_pedido_asigna_la_mas_barata_sin_aviso(): void
    {
        $r = (new ServicioAsignacion)->asignar('centro', '2026-11-01', '2026-11-03', 2, 0, null);

        $this->assertSame('sencilla', $r['habitacion']['tipo']);
        $this->assertNull($r['aviso']);
    }

    public function test_cambio_de_tipo_cuando_la_pedida_esta_ocupada_avisa(): void
    {
        // M-301 (única sencilla de montana) ocupada 2026-12-05 a 2026-12-08.
        $r = (new ServicioAsignacion)->asignar('montana', '2026-12-06', '2026-12-07', 2, 0, 'sencilla');

        $this->assertSame('doble', $r['habitacion']['tipo']);
        $this->assertStringContainsString('sencilla', (string) $r['aviso']);
    }

    public function test_sin_disponibilidad_sugiere_otra_ubicacion(): void
    {
        try {
            (new ServicioAsignacion)->asignar('playa', '2026-12-11', '2026-12-12', 5, 0, null);
            $this->fail('Debió lanzar SinDisponibilidadException');
        } catch (SinDisponibilidadException $e) {
            $this->assertStringContainsString('Sugerencia', $e->getMessage());
            $this->assertStringContainsString('centro', $e->getMessage());
        }
    }

    // Pruebas C: ServicioPrecio

    public function test_precio_devuelve_todos_los_campos_del_desglose(): void
    {
        $desglose = (new ServicioPrecio)->calcular(
            ['id' => 'C-201', 'ubicacion' => 'centro', 'tipo' => 'sencilla'],
            '2026-11-01',
            '2026-11-03'
        );

        $this->assertCount(7, $desglose);
        $this->assertArrayHasKey('noches', $desglose);
        $this->assertArrayHasKey('tarifa_por_noche', $desglose);
        $this->assertArrayHasKey('recargo', $desglose);
        $this->assertArrayHasKey('descuento', $desglose);
        $this->assertArrayHasKey('subtotal', $desglose);
        $this->assertArrayHasKey('iva', $desglose);
        $this->assertArrayHasKey('total', $desglose);
    }

    public function test_precio_los_campos_del_desglose_tienen_el_tipo_de_dato_correcto(): void
    {
        $desglose = (new ServicioPrecio)->calcular(
            ['id' => 'C-201', 'ubicacion' => 'centro', 'tipo' => 'sencilla'],
            '2026-11-01',
            '2026-11-03'
        );

        $this->assertIsInt($desglose['noches']);
        $this->assertIsFloat($desglose['tarifa_por_noche']);
        $this->assertIsFloat($desglose['recargo']);
        $this->assertIsFloat($desglose['descuento']);
        $this->assertIsFloat($desglose['subtotal']);
        $this->assertIsFloat($desglose['iva']);
        $this->assertIsFloat($desglose['total']);
    }

    public function test_precio_aplica_descuento_del_cinco_por_ciento_desde_cinco_noches(): void
    {
        $desglose = (new ServicioPrecio)->calcular(
            ['id' => 'C-201', 'ubicacion' => 'centro', 'tipo' => 'sencilla'],
            '2026-11-01',
            '2026-11-06'
        );

        $this->assertSame(5, $desglose['noches']);
        $this->assertSame(200.0, $desglose['descuento']);
        $this->assertSame(3800.0, $desglose['subtotal']);
        $this->assertSame(608.0, $desglose['iva']);
        $this->assertSame(4408.0, $desglose['total']);
    }

    public function test_precio_aplica_descuento_del_diez_por_ciento_desde_diez_noches(): void
    {
        $desglose = (new ServicioPrecio)->calcular(
            ['id' => 'C-201', 'ubicacion' => 'centro', 'tipo' => 'sencilla'],
            '2026-11-01',
            '2026-11-11'
        );

        $this->assertSame(10, $desglose['noches']);
        $this->assertSame(800.0, $desglose['descuento']);
        $this->assertSame(7200.0, $desglose['subtotal']);
        $this->assertSame(1152.0, $desglose['iva']);
        $this->assertSame(8352.0, $desglose['total']);
    }

    public function test_temporada_alta_aumenta_el_total_para_la_misma_habitacion_y_duracion(): void
    {
        $servicio = new ServicioPrecio;
        $habitacion = ['id' => 'C-201', 'ubicacion' => 'centro', 'tipo' => 'sencilla'];
        $temporadaBaja = $servicio->calcular($habitacion, '2026-06-01', '2026-06-03');
        $temporadaAlta = $servicio->calcular($habitacion, '2026-07-01', '2026-07-03');

        $this->assertGreaterThan($temporadaBaja['total'], $temporadaAlta['total']);
    }

    public function test_descuento_de_estancia_larga_reduce_la_tarifa_promedio(): void
    {
        $desglose = (new ServicioPrecio)->calcular(
            ['id' => 'C-201', 'ubicacion' => 'centro', 'tipo' => 'sencilla'],
            '2026-11-01',
            '2026-11-06'
        );

        $tarifaPromedioPorNoche = $desglose['subtotal'] / $desglose['noches'];

        $this->assertGreaterThan(0.0, $desglose['descuento']);
        $this->assertLessThan($desglose['tarifa_por_noche'], $tarifaPromedioPorNoche);
    }

    public function test_precio_ubicacion_playa_es_mas_cara_que_montana_y_montana_mas_que_centro(): void
    {
        $servicio = new ServicioPrecio;

        $playa = $servicio->calcular(['id' => 'P-101', 'ubicacion' => 'playa', 'tipo' => 'sencilla'], '2026-11-01', '2026-11-03');
        $centro = $servicio->calcular(['id' => 'C-201', 'ubicacion' => 'centro', 'tipo' => 'sencilla'], '2026-11-01', '2026-11-03');
        $montana = $servicio->calcular(['id' => 'M-301', 'ubicacion' => 'montana', 'tipo' => 'sencilla'], '2026-11-01', '2026-11-03');

        $this->assertGreaterThan($montana['tarifa_por_noche'], $playa['tarifa_por_noche']);
        $this->assertGreaterThan($centro['tarifa_por_noche'], $montana['tarifa_por_noche']);
        $this->assertGreaterThan($montana['total'], $playa['total']);
        $this->assertGreaterThan($centro['total'], $montana['total']);
    }

    // Pruebas de líder

    public function test_uso_correcto_cotiza_sencilla_en_centro_sin_recargo_ni_descuento(): void
    {
        $r = $this->cotizador()->cotizar([
            'ubicacion' => 'centro', 'entrada' => '2026-12-01', 'salida' => '2026-12-04',
            'adultos' => 2, 'ninos' => 0, 'tipo' => 'sencilla',
        ]);

        $this->assertSame('centro', $r['habitacion']['ubicacion']);
        $this->assertSame('sencilla', $r['habitacion']['tipo']);
        $this->assertNull($r['aviso']);
        $this->assertSame(3, $r['desglose']['noches']);
        $this->assertEquals(800, $r['desglose']['tarifa_por_noche']);
        $this->assertEquals(0, $r['desglose']['recargo']);
        $this->assertEquals(0, $r['desglose']['descuento']);
        $this->assertEquals(2400, $r['desglose']['subtotal']);
        $this->assertEquals(384, $r['desglose']['iva']);
        $this->assertEquals(2784, $r['desglose']['total']);
    }

    public function test_uso_correcto_integra_temporada_alta_con_un_nino_en_playa(): void
    {
        // 2 adultos + 1 niño = 2.5 -> 3 personas: caben en doble (playa x 1.3 = 1560 por noche).
        $r = $this->cotizador()->cotizar([
            'ubicacion' => 'playa', 'entrada' => '2026-12-20', 'salida' => '2026-12-23',
            'adultos' => 2, 'ninos' => 1, 'tipo' => 'doble',
        ]);

        $this->assertSame('doble', $r['habitacion']['tipo']);
        $this->assertNull($r['aviso']);
        $this->assertSame(3, $r['desglose']['noches']);
        $this->assertEquals(1560, $r['desglose']['tarifa_por_noche']);
        $this->assertEquals(1170, $r['desglose']['recargo']);
        $this->assertEquals(5850, $r['desglose']['subtotal']);
        $this->assertEquals(936, $r['desglose']['iva']);
        $this->assertEquals(6786, $r['desglose']['total']);
    }

    public function test_uso_correcto_cambia_de_tipo_con_aviso_y_cobra_la_habitacion_asignada(): void
    {
        // P-105 (única familiar de playa) está ocupada del 10 al 15 de diciembre.
        $r = $this->cotizador()->cotizar([
            'ubicacion' => 'playa', 'entrada' => '2026-12-10', 'salida' => '2026-12-15',
            'adultos' => 2, 'ninos' => 0, 'tipo' => 'familiar',
        ]);

        $this->assertSame('sencilla', $r['habitacion']['tipo']);
        $this->assertStringContainsString('familiar', (string) $r['aviso']);
        $this->assertSame(5, $r['desglose']['noches']);
        $this->assertEquals(1040, $r['desglose']['tarifa_por_noche']);
        $this->assertEquals(260, $r['desglose']['descuento']);
        $this->assertEquals(4940, $r['desglose']['subtotal']);
        $this->assertEqualsWithDelta(790.4, $r['desglose']['iva'], 0.001);
        $this->assertEqualsWithDelta(5730.4, $r['desglose']['total'], 0.001);
    }

    private function cotizador(): ServicioCotizador
    {
        return new ServicioCotizador(new ServicioAsignacion, new ServicioPrecio);
    }
}
