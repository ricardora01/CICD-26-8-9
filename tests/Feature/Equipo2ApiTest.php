<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Equipo 2 - Pruebas funcionales del endpoint POST /api/equipo-2/cotizar-envio.
 *
 * Cada integrante agrega sus métodos DENTRO de su sección.
 * No borrar ni modificar pruebas de otros integrantes.
 */
class Equipo2ApiTest extends TestCase
{
    private const ENDPOINT = '/api/equipo-2/cotizar-envio';

    /**
     * Solicitud válida base: zona local, servicio estándar, un paquete de 2 kg
     * de 30x20x10 cm. Usa $cambios para sobrescribir o agregar campos.
     *
     * @param  array<string, mixed>  $cambios
     * @return array<string, mixed>
     */
    private function solicitud(array $cambios = []): array
    {
        return array_merge([
            'zona' => 'local',
            'servicio' => 'estandar',
            'paquetes' => [
                ['peso_kg' => 2, 'largo_cm' => 30, 'ancho_cm' => 20, 'alto_cm' => 10],
            ],
        ], $cambios);
    }

    // =====================================================================
    // Líder - Uso correcto y cálculos
    // =====================================================================

    public function test_responde_200_con_cotizacion_valida(): void
    {
        $this->postJson(self::ENDPOINT, $this->solicitud())
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.zona', 'local')
            ->assertJsonPath('data.servicio', 'estandar')
            ->assertJsonPath('data.total', 34.8);
    }

    public function test_respuesta_exitosa_tiene_la_estructura_documentada(): void
    {
        $this->postJson(self::ENDPOINT, $this->solicitud())
            ->assertOk()
            ->assertExactJsonStructure([
                'success',
                'data' => [
                    'zona',
                    'servicio',
                    'paquetes' => [
                        '*' => ['indice', 'peso_real_kg', 'peso_volumetrico_kg', 'peso_cobrable_kg', 'costo'],
                    ],
                    'subtotal',
                    'cupon',
                    'descuento_porcentaje',
                    'descuento',
                    'iva',
                    'total',
                    'moneda',
                ],
            ]);
    }

    public function test_devuelve_el_desglose_de_cada_paquete(): void
    {
        $this->postJson(self::ENDPOINT, $this->solicitud([
            'zona' => 'nacional',
            'paquetes' => [
                ['peso_kg' => 1, 'largo_cm' => 50, 'ancho_cm' => 40, 'alto_cm' => 30],
            ],
        ]))
            ->assertOk()
            ->assertJsonPath('data.paquetes.0.indice', 1)
            ->assertJsonPath('data.paquetes.0.peso_real_kg', 1.0)
            ->assertJsonPath('data.paquetes.0.peso_volumetrico_kg', 12.0)
            ->assertJsonPath('data.paquetes.0.peso_cobrable_kg', 12.0)
            ->assertJsonPath('data.paquetes.0.costo', 480.0);
    }

    public function test_aplica_cupon_valido_y_lo_refleja_en_la_respuesta(): void
    {
        $this->postJson(self::ENDPOINT, $this->solicitud(['cupon' => 'ENVIO10']))
            ->assertOk()
            ->assertJsonPath('data.cupon', 'ENVIO10')
            ->assertJsonPath('data.descuento_porcentaje', 10)
            ->assertJsonPath('data.descuento', 3.0)
            ->assertJsonPath('data.total', 31.32);
    }

    public function test_sin_cupon_no_hay_descuento(): void
    {
        $this->postJson(self::ENDPOINT, $this->solicitud())
            ->assertOk()
            ->assertJsonPath('data.cupon', null)
            ->assertJsonPath('data.descuento_porcentaje', 0)
            ->assertJsonPath('data.descuento', 0.0);
    }

    public function test_cotiza_dia_siguiente_en_zona_nacional(): void
    {
        // 2 kg x $40.00 x 2 = $160.00; IVA $25.60; total $185.60
        $this->postJson(self::ENDPOINT, $this->solicitud(['zona' => 'nacional', 'servicio' => 'dia_siguiente']))
            ->assertOk()
            ->assertJsonPath('data.subtotal', 160.0)
            ->assertJsonPath('data.iva', 25.6)
            ->assertJsonPath('data.total', 185.6);
    }

    // =====================================================================
    // Integrante 2 - Valores límite y precisión de cálculos
    // =====================================================================

    // =====================================================================
    // Integrante 3 - Entradas inválidas y tipos de datos
    // =====================================================================

    // =====================================================================
    // Integrante 4 - Reglas de negocio, abuso y manejo de errores
    // =====================================================================
    
        public function test_rechaza_dia_siguiente_en_zona_extendida_con_regla_de_negocio(): void
    {
        $respuesta = $this->postJson(self::ENDPOINT, $this->solicitud([
            'zona' => 'extendida',
            'servicio' => 'dia_siguiente',
        ]));

        $respuesta->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('error.codigo', 'REGLA_NEGOCIO');

        $this->assertStringContainsString('dia_siguiente', $respuesta->json('error.mensaje'));
    }

    public function test_express_si_esta_disponible_en_zona_extendida(): void
    {
        // 2 kg x $60.00 x 1.5 = $180.00; IVA $28.80; total $208.80
        $this->postJson(self::ENDPOINT, $this->solicitud(['zona' => 'extendida', 'servicio' => 'express']))
            ->assertOk()
            ->assertJsonPath('data.subtotal', 180.0)
            ->assertJsonPath('data.iva', 28.8)
            ->assertJsonPath('data.total', 208.8);
    }

    public function test_express_rechaza_paquete_de_mas_de_30_kg_por_peso_real(): void
    {
        $this->postJson(self::ENDPOINT, $this->solicitud([
            'servicio' => 'express',
            'paquetes' => [['peso_kg' => 30.5, 'largo_cm' => 30, 'ancho_cm' => 20, 'alto_cm' => 10]],
        ]))
            ->assertStatus(422)
            ->assertJsonPath('error.codigo', 'REGLA_NEGOCIO');
    }

    public function test_express_rechaza_paquete_ligero_que_supera_30_kg_por_peso_volumetrico(): void
    {
        // 100x100x20 / 5000 = 40 kg volumetricos contra 1 kg real
        $this->postJson(self::ENDPOINT, $this->solicitud([
            'servicio' => 'express',
            'paquetes' => [['peso_kg' => 1, 'largo_cm' => 100, 'ancho_cm' => 100, 'alto_cm' => 20]],
        ]))
            ->assertStatus(422)
            ->assertJsonPath('error.codigo', 'REGLA_NEGOCIO');
    }

    public function test_un_paquete_que_excede_express_invalida_toda_la_cotizacion(): void
    {
        $this->postJson(self::ENDPOINT, $this->solicitud([
            'servicio' => 'express',
            'paquetes' => [
                ['peso_kg' => 2, 'largo_cm' => 30, 'ancho_cm' => 20, 'alto_cm' => 10],
                ['peso_kg' => 31, 'largo_cm' => 30, 'ancho_cm' => 20, 'alto_cm' => 10],
            ],
        ]))
            ->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonMissingPath('data');
    }

    public function test_rechaza_cupon_con_formato_valido_pero_inexistente(): void
    {
        $this->postJson(self::ENDPOINT, $this->solicitud(['cupon' => 'NOEXISTE']))
            ->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('error.codigo', 'REGLA_NEGOCIO');
    }

    public function test_rechaza_campos_extra_dentro_de_un_paquete_para_manipular_el_costo(): void
    {
        $this->postJson(self::ENDPOINT, $this->solicitud([
            'paquetes' => [
                ['peso_kg' => 2, 'largo_cm' => 30, 'ancho_cm' => 20, 'alto_cm' => 10, 'costo' => 0],
            ],
        ]))
            ->assertStatus(422)
            ->assertJsonPath('error.codigo', 'VALIDACION');
    }

    public function test_ignora_campos_extra_que_intentan_fijar_el_total(): void
    {
        $this->postJson(self::ENDPOINT, $this->solicitud(['total' => 0, 'subtotal' => 0, 'descuento' => 99]))
            ->assertOk()
            ->assertJsonPath('data.total', 34.8)
            ->assertJsonPath('data.descuento', 0.0);
    }

    public function test_rechaza_metodos_http_distintos_de_post(): void
    {
        foreach (['GET', 'PUT', 'PATCH', 'DELETE'] as $metodo) {
            $this->json($metodo, self::ENDPOINT)->assertStatus(405);
        }
    }

    public function test_el_error_de_regla_de_negocio_no_expone_informacion_interna(): void
    {
        $respuesta = $this->postJson(self::ENDPOINT, $this->solicitud([
            'zona' => 'extendida',
            'servicio' => 'dia_siguiente',
        ]));

        $respuesta->assertStatus(422)
            ->assertExactJsonStructure(['success', 'error' => ['codigo', 'mensaje']]);

        $this->assertStringNotContainsString('trace', $respuesta->getContent());
        $this->assertStringNotContainsString('.php', $respuesta->getContent());
    }
}
