<?php

namespace Tests\Feature;

use Carbon\Carbon;
use Tests\TestCase;

class Equipo04ApiTest extends TestCase
{
    private const ENDPOINT = '/api/equipo-4/cotizar';

    protected function setUp(): void
    {
        parent::setUp();

        // "Hoy" queda fijo para que after_or_equal:today no dependa del dia real.
        Carbon::setTestNow('2026-12-01');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    /**
     * Revisa que ninguna respuesta exponga informacion interna.
     */
    protected function assertSinDatosInternos(string $contenido): void
    {
        foreach (['Exception', 'vendor', 'Stack trace', 'SQLSTATE', 'app\\'] as $texto) {
            $this->assertStringNotContainsString($texto, $contenido);
        }
    }

    // USO CORRECTO

    public function test_uso_correcto_cotiza_sencilla_en_centro(): void
    {
        $respuesta = $this->postJson(self::ENDPOINT, [
            'ubicacion' => 'centro',
            'entrada' => '2026-12-02',
            'salida' => '2026-12-04',
            'adultos' => 2,
            'ninos' => 0,
            'tipo' => 'sencilla',
        ]);

        $respuesta->assertOk()
            ->assertJsonStructure([
                'exito',
                'datos' => ['habitacion', 'aviso', 'desglose'],
            ])
            ->assertJsonPath('exito', true);

        $this->assertIsArray($respuesta->json('datos.desglose'));
    }

    public function test_uso_correcto_familia_con_nino_en_playa_temporada_alta(): void
    {
        $respuesta = $this->postJson(self::ENDPOINT, [
            'ubicacion' => 'playa',
            'entrada' => '2026-12-20',
            'salida' => '2026-12-23',
            'adultos' => 2,
            'ninos' => 1,
        ]);

        $respuesta->assertOk()
            ->assertJsonPath('exito', true)
            ->assertJsonStructure(['datos' => ['habitacion', 'desglose']]);
    }

    public function test_uso_correcto_cambio_de_tipo_incluye_aviso(): void
    {
        // Dos adultos y un nino son tres personas: no caben en sencilla.
        $respuesta = $this->postJson(self::ENDPOINT, [
            'ubicacion' => 'centro',
            'entrada' => '2026-12-02',
            'salida' => '2026-12-04',
            'adultos' => 2,
            'ninos' => 1,
            'tipo' => 'sencilla',
        ]);

        $respuesta->assertOk()->assertJsonPath('exito', true);

        $this->assertNotNull($respuesta->json('datos.aviso'));
    }

    public function test_uso_correcto_cotiza_en_las_tres_ubicaciones(): void
    {
        foreach (['playa', 'centro', 'montana'] as $ubicacion) {
            $this->postJson(self::ENDPOINT, [
                'ubicacion' => $ubicacion,
                'entrada' => '2026-12-02',
                'salida' => '2026-12-04',
                'adultos' => 1,
            ])
                ->assertOk()
                ->assertJsonPath('exito', true);
        }
    }

    // VALORES LIMITE (B agrega sus pruebas aqui)

    // ENTRADAS INVALIDAS (C agrega sus pruebas aqui)

    // ABUSO Y MANEJO DE ERRORES (D agrega sus pruebas aqui)
}
