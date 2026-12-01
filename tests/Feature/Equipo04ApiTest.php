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
    public function test_limite_treinta_noches_es_valido_y_treinta_y_una_se_rechaza(): void
    {
        $base = ['ubicacion' => 'centro', 'entrada' => '2026-12-02', 'adultos' => 1];

        $this->postJson(self::ENDPOINT, $base + ['salida' => '2027-01-01'])
            ->assertOk();

        $this->postJson(self::ENDPOINT, $base + ['salida' => '2027-01-02'])
            ->assertUnprocessable()
            ->assertJsonPath('exito', false);
    }

    public function test_limite_una_noche_es_valida(): void
    {
        $this->postJson(self::ENDPOINT, [
            'ubicacion' => 'centro',
            'entrada' => '2026-12-02',
            'salida' => '2026-12-03',
            'adultos' => 1,
        ])
            ->assertOk()
            ->assertJsonPath('exito', true);
    }

    public function test_limite_entrada_hoy_es_valida_y_ayer_se_rechaza(): void
    {
        $this->postJson(self::ENDPOINT, [
            'ubicacion' => 'centro',
            'entrada' => '2026-12-01',
            'salida' => '2026-12-03',
            'adultos' => 1,
        ])->assertOk();

        $this->postJson(self::ENDPOINT, [
            'ubicacion' => 'centro',
            'entrada' => '2026-11-30',
            'salida' => '2026-12-03',
            'adultos' => 1,
        ])
            ->assertUnprocessable()
            ->assertJsonPath('exito', false);
    }

    public function test_limite_once_personas_se_rechazan_y_diez_no_tienen_habitacion(): void
    {
        $base = [
            'ubicacion' => 'centro',
            'entrada' => '2026-12-02',
            'salida' => '2026-12-04',
        ];

        // 11 personas superan el máximo permitido por la validación.
        $this->postJson(self::ENDPOINT, $base + ['adultos' => 11])
            ->assertUnprocessable()
            ->assertJsonPath('exito', false);

        // 10 personas pasan la validación, pero ninguna habitación tiene esa capacidad.
        $this->postJson(self::ENDPOINT, $base + ['adultos' => 10])
            ->assertStatus(409)
            ->assertJsonPath('exito', false);
    }

    public function test_limite_dos_ninos_cuentan_como_una_persona(): void
    {
        // 1 adulto + 2 niños = 2 personas: caben en sencilla sin aviso de cambio.
        $respuesta = $this->postJson(self::ENDPOINT, [
            'ubicacion' => 'centro',
            'entrada' => '2026-12-02',
            'salida' => '2026-12-04',
            'adultos' => 1,
            'ninos' => 2,
            'tipo' => 'sencilla',
        ]);

        $respuesta->assertOk()->assertJsonPath('exito', true);
        $this->assertNull($respuesta->json('datos.aviso'));
    }
    // ENTRADAS INVALIDAS

    public function test_invalida_ubicaciones_inexistentes_se_rechazan(): void
    {
        foreach (['luna', '', '123'] as $ubicacion) {
            $respuesta = $this->postJson(self::ENDPOINT, [
                'ubicacion' => $ubicacion,
                'entrada' => '2026-12-02',
                'salida' => '2026-12-04',
                'adultos' => 2,
            ]);

            $respuesta->assertUnprocessable()
                ->assertJsonStructure(['exito', 'mensaje'])
                ->assertJsonPath('exito', false);

            $this->assertNotSame('', $respuesta->json('mensaje'));
        }
    }

    public function test_invalida_campos_faltantes_se_rechazan(): void
    {
        $this->postJson(self::ENDPOINT, [])
            ->assertUnprocessable()
            ->assertJsonPath('exito', false);

        $this->postJson(self::ENDPOINT, ['ubicacion' => 'centro'])
            ->assertUnprocessable()
            ->assertJsonPath('exito', false);
    }

    public function test_invalida_adultos_con_valores_incorrectos_se_rechazan(): void
    {
        foreach ([0, -1, 'abc', 1.5] as $adultos) {
            $this->postJson(self::ENDPOINT, [
                'ubicacion' => 'centro',
                'entrada' => '2026-12-02',
                'salida' => '2026-12-04',
                'adultos' => $adultos,
            ])
                ->assertUnprocessable()
                ->assertJsonPath('exito', false);
        }
    }

    public function test_invalida_ninos_negativos_se_rechazan(): void
    {
        $this->postJson(self::ENDPOINT, [
            'ubicacion' => 'centro',
            'entrada' => '2026-12-02',
            'salida' => '2026-12-04',
            'adultos' => 1,
            'ninos' => -1,
        ])
            ->assertUnprocessable()
            ->assertJsonPath('exito', false);
    }

    public function test_invalida_formatos_de_fecha_no_permitidos_se_rechazan(): void
    {
        foreach (['02/12/2026', 'manana', '2026-13-45', '2026-12-2'] as $fecha) {
            $this->postJson(self::ENDPOINT, [
                'ubicacion' => 'centro',
                'entrada' => $fecha,
                'salida' => '2026-12-04',
                'adultos' => 1,
            ])
                ->assertUnprocessable()
                ->assertJsonPath('exito', false);
        }
    }

    public function test_invalida_salida_igual_o_anterior_a_la_entrada_se_rechaza(): void
    {
        foreach (['2026-12-04', '2026-12-03'] as $salida) {
            $this->postJson(self::ENDPOINT, [
                'ubicacion' => 'centro',
                'entrada' => '2026-12-04',
                'salida' => $salida,
                'adultos' => 1,
            ])
                ->assertUnprocessable()
                ->assertJsonPath('exito', false);
        }
    }

    public function test_invalida_tipo_de_suite_inexistente_se_rechaza(): void
    {
        $this->postJson(self::ENDPOINT, [
            'ubicacion' => 'centro',
            'entrada' => '2026-12-02',
            'salida' => '2026-12-04',
            'adultos' => 1,
            'tipo' => 'presidencial',
        ])
            ->assertUnprocessable()
            ->assertJsonPath('exito', false);
    }

    // ABUSO Y MANEJO DE ERRORES

    public function test_abuso_sin_disponibilidad_responde_409_sin_datos_internos(): void
    {
        // Seis personas solo caben en familiar, y la de playa esta ocupada del 10 al 15.
        $respuesta = $this->postJson(self::ENDPOINT, [
            'ubicacion' => 'playa',
            'entrada' => '2026-12-11',
            'salida' => '2026-12-13',
            'adultos' => 6,
        ]);

        $respuesta->assertStatus(409)
            ->assertJsonStructure(['exito', 'mensaje'])
            ->assertJsonPath('exito', false);

        $this->assertSinDatosInternos((string) $respuesta->getContent());
    }

    public function test_abuso_reserva_que_se_traslapa_con_una_existente_se_rechaza(): void
    {
        $respuesta = $this->postJson(self::ENDPOINT, [
            'ubicacion' => 'playa',
            'entrada' => '2026-12-12',
            'salida' => '2026-12-14',
            'adultos' => 6,
        ]);

        $respuesta->assertStatus(409)->assertJsonPath('exito', false);
    }

    public function test_abuso_salir_el_dia_que_otro_entra_es_valido(): void
    {
        // La reserva de P-105 empieza el 10: una estancia que termina el 10 no choca.
        $this->postJson(self::ENDPOINT, [
            'ubicacion' => 'playa',
            'entrada' => '2026-12-08',
            'salida' => '2026-12-10',
            'adultos' => 6,
        ])
            ->assertOk()
            ->assertJsonPath('exito', true);
    }

    public function test_abuso_textos_largos_y_caracteres_raros_no_exponen_informacion(): void
    {
        $valores = [
            str_repeat('a', 10000),
            '<script>alert(1)</script>',
            "' OR 1=1 --",
            '../../.env',
        ];

        foreach ($valores as $valor) {
            $respuesta = $this->postJson(self::ENDPOINT, [
                'ubicacion' => $valor,
                'entrada' => '2026-12-02',
                'salida' => '2026-12-04',
                'adultos' => 1,
            ]);

            $respuesta->assertUnprocessable()->assertJsonPath('exito', false);

            $this->assertSinDatosInternos((string) $respuesta->getContent());
        }
    }

    public function test_abuso_tipos_de_dato_inesperados_se_rechazan_sin_error_interno(): void
    {
        $respuesta = $this->postJson(self::ENDPOINT, [
            'ubicacion' => ['playa'],
            'entrada' => ['2026-12-02'],
            'salida' => 12345,
            'adultos' => ['uno'],
        ]);

        $respuesta->assertUnprocessable()->assertJsonPath('exito', false);

        $this->assertSinDatosInternos((string) $respuesta->getContent());
    }

    public function test_abuso_metodo_no_permitido_no_expone_informacion(): void
    {
        config(['app.debug' => false]);

        $respuesta = $this->getJson(self::ENDPOINT);

        $respuesta->assertStatus(405);

        $this->assertSinDatosInternos((string) $respuesta->getContent());
    }
}
