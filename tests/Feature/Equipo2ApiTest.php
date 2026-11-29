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

    public function test_acepta_el_peso_maximo_de_70_kg(): void
    {
        // 70 kg es el máximo permitido por paquete.
        $datos = $this->solicitud();
        $datos['paquetes'][0]['peso_kg'] = 70;

        $this->postJson(self::ENDPOINT, $datos)
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.paquetes.0.peso_real_kg', 70.0);
    }

    public function test_rechaza_peso_de_70_01_kg(): void
    {
        // Apenas arriba del máximo ya se rechaza.
        $datos = $this->solicitud();
        $datos['paquetes'][0]['peso_kg'] = 70.01;

        $this->postJson(self::ENDPOINT, $datos)
            ->assertStatus(422)
            ->assertJsonPath('error.codigo', 'VALIDACION')
            ->assertJsonStructure(['error' => ['detalles' => ['paquetes.0.peso_kg']]]);
    }

    public function test_rechaza_peso_de_0_09_kg(): void
    {
        // Apenas abajo del mínimo (0.1 kg) se rechaza.
        $datos = $this->solicitud();
        $datos['paquetes'][0]['peso_kg'] = 0.09;

        $this->postJson(self::ENDPOINT, $datos)
            ->assertStatus(422)
            ->assertJsonPath('error.codigo', 'VALIDACION')
            ->assertJsonStructure(['error' => ['detalles' => ['paquetes.0.peso_kg']]]);
    }

    public function test_acepta_las_medidas_maximas_de_150_cm(): void
    {
        // 150 cm es la medida máxima en los tres lados.
        $datos = $this->solicitud();
        $datos['paquetes'][0]['largo_cm'] = 150;
        $datos['paquetes'][0]['ancho_cm'] = 150;
        $datos['paquetes'][0]['alto_cm'] = 150;

        // 150 x 150 x 150 / 5000 = 675 kg volumétricos
        $this->postJson(self::ENDPOINT, $datos)
            ->assertOk()
            ->assertJsonPath('data.paquetes.0.peso_volumetrico_kg', 675.0);
    }

    public function test_rechaza_largo_fuera_de_rango_por_arriba_y_por_abajo(): void
    {
        // 151 cm (uno más del máximo) y 0.5 cm (menos del mínimo de 1 cm).
        foreach ([151, 0.5] as $largo) {
            $datos = $this->solicitud();
            $datos['paquetes'][0]['largo_cm'] = $largo;

            $this->postJson(self::ENDPOINT, $datos)
                ->assertStatus(422)
                ->assertJsonPath('error.codigo', 'VALIDACION')
                ->assertJsonStructure(['error' => ['detalles' => ['paquetes.0.largo_cm']]]);
        }
    }

    public function test_rechaza_una_lista_de_paquetes_vacia(): void
    {
        // Mandar cero paquetes no tiene sentido.
        $this->postJson(self::ENDPOINT, $this->solicitud(['paquetes' => []]))
            ->assertStatus(422)
            ->assertJsonPath('error.codigo', 'VALIDACION')
            ->assertJsonStructure(['error' => ['detalles' => ['paquetes']]]);
    }

    public function test_rechaza_seis_paquetes_por_la_api_con_mensaje_claro(): void
    {
        // El máximo son 5 paquetes; con 6 la API explica el motivo.
        $paquete = ['peso_kg' => 2, 'largo_cm' => 30, 'ancho_cm' => 20, 'alto_cm' => 10];

        $this->postJson(self::ENDPOINT, $this->solicitud(['paquetes' => array_fill(0, 6, $paquete)]))
            ->assertStatus(422)
            ->assertJsonPath('error.codigo', 'VALIDACION')
            ->assertJsonPath('error.detalles.paquetes.0', 'No se pueden enviar más de 5 paquetes.');
    }

    public function test_rechaza_express_con_30_5_kg_por_regla_de_negocio(): void
    {
        // El dato está bien escrito, pero rompe la regla de máximo 30 kg en express.
        $datos = $this->solicitud(['servicio' => 'express']);
        $datos['paquetes'][0]['peso_kg'] = 30.5;

        $this->postJson(self::ENDPOINT, $datos)
            ->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('error.codigo', 'REGLA_NEGOCIO');
    }

    // =====================================================================
    // Integrante 3 - Entradas inválidas y tipos de datos
    // =====================================================================

    public function test_rechaza_la_solicitud_si_falta_la_zona(): void
    {
        // Sin zona, la API avisa que es obligatoria.
        $datos = $this->solicitud();
        unset($datos['zona']);

        $this->postJson(self::ENDPOINT, $datos)
            ->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('error.codigo', 'VALIDACION')
            ->assertJsonPath('error.detalles.zona.0', 'El campo zona es obligatorio.');
    }

    public function test_rechaza_una_zona_inexistente(): void
    {
        // "luna" no es una de las zonas permitidas.
        $this->postJson(self::ENDPOINT, $this->solicitud(['zona' => 'luna']))
            ->assertStatus(422)
            ->assertJsonPath('error.codigo', 'VALIDACION')
            ->assertJsonPath('error.detalles.zona.0', 'El valor de zona no es válido.');
    }

    public function test_rechaza_un_servicio_inexistente(): void
    {
        // "urgente" no es uno de los servicios permitidos.
        $this->postJson(self::ENDPOINT, $this->solicitud(['servicio' => 'urgente']))
            ->assertStatus(422)
            ->assertJsonPath('error.codigo', 'VALIDACION')
            ->assertJsonStructure(['error' => ['detalles' => ['servicio']]]);
    }

    public function test_rechaza_un_peso_escrito_con_letras(): void
    {
        // Mandan texto donde va un número.
        $datos = $this->solicitud();
        $datos['paquetes'][0]['peso_kg'] = 'abc';

        $this->postJson(self::ENDPOINT, $datos)
            ->assertStatus(422)
            ->assertJsonPath('error.codigo', 'VALIDACION')
            ->assertJsonStructure(['error' => ['detalles' => ['paquetes.0.peso_kg']]]);
    }

    public function test_rechaza_un_paquete_sin_alto(): void
    {
        // Al paquete le falta una de sus medidas.
        $datos = $this->solicitud(['paquetes' => [
            ['peso_kg' => 2, 'largo_cm' => 30, 'ancho_cm' => 20],
        ]]);

        $this->postJson(self::ENDPOINT, $datos)
            ->assertStatus(422)
            ->assertJsonPath('error.codigo', 'VALIDACION')
            ->assertJsonStructure(['error' => ['detalles' => ['paquetes.0.alto_cm']]]);
    }

    public function test_rechaza_un_cupon_en_minusculas(): void
    {
        // Los cupones van en MAYÚSCULAS.
        $this->postJson(self::ENDPOINT, $this->solicitud(['cupon' => 'envio10']))
            ->assertStatus(422)
            ->assertJsonPath('error.codigo', 'VALIDACION')
            ->assertJsonPath('error.detalles.cupon.0', 'El cupón debe tener de 4 a 12 letras mayúsculas o números.');
    }

    public function test_rechaza_un_cupon_demasiado_corto(): void
    {
        // Un cupón necesita mínimo 4 caracteres.
        $this->postJson(self::ENDPOINT, $this->solicitud(['cupon' => 'ABC']))
            ->assertStatus(422)
            ->assertJsonPath('error.codigo', 'VALIDACION')
            ->assertJsonStructure(['error' => ['detalles' => ['cupon']]]);
    }

    public function test_rechaza_paquetes_enviados_como_objeto(): void
    {
        // "paquetes" debe ser una lista, no un objeto con nombres.
        $paquete = ['peso_kg' => 2, 'largo_cm' => 30, 'ancho_cm' => 20, 'alto_cm' => 10];

        $this->postJson(self::ENDPOINT, $this->solicitud(['paquetes' => ['a' => $paquete]]))
            ->assertStatus(422)
            ->assertJsonPath('error.codigo', 'VALIDACION')
            ->assertJsonStructure(['error' => ['detalles' => ['paquetes']]]);
    }

    public function test_rechaza_paquetes_enviados_como_texto(): void
    {
        // "paquetes" debe ser una lista, no una palabra.
        $this->postJson(self::ENDPOINT, $this->solicitud(['paquetes' => 'muchos']))
            ->assertStatus(422)
            ->assertJsonPath('error.codigo', 'VALIDACION')
            ->assertJsonStructure(['error' => ['detalles' => ['paquetes']]]);
    }

    public function test_rechaza_la_zona_enviada_como_arreglo(): void
    {
        // La zona debe ser texto, no una lista.
        $this->postJson(self::ENDPOINT, $this->solicitud(['zona' => ['local']]))
            ->assertStatus(422)
            ->assertJsonPath('error.codigo', 'VALIDACION')
            ->assertJsonStructure(['error' => ['detalles' => ['zona']]]);
    }

    public function test_rechaza_un_peso_booleano(): void
    {
        // El peso debe ser un número, no verdadero/falso.
        $datos = $this->solicitud();
        $datos['paquetes'][0]['peso_kg'] = true;

        $this->postJson(self::ENDPOINT, $datos)
            ->assertStatus(422)
            ->assertJsonPath('error.codigo', 'VALIDACION')
            ->assertJsonStructure(['error' => ['detalles' => ['paquetes.0.peso_kg']]]);
    }

    public function test_acepta_numeros_enviados_como_texto(): void
    {
        // "2.5" entre comillas sigue siendo un número válido.
        $datos = $this->solicitud(['paquetes' => [
            ['peso_kg' => '2.5', 'largo_cm' => '30', 'ancho_cm' => '20', 'alto_cm' => '10'],
        ]]);

        $this->postJson(self::ENDPOINT, $datos)
            ->assertOk()
            ->assertJsonPath('data.paquetes.0.peso_cobrable_kg', 2.5);
    }

    public function test_rechaza_un_json_mal_formado(): void
    {
        // Un JSON cortado a la mitad no debe tronar la API.
        $this->call('POST', self::ENDPOINT, [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
        ], '{"zona": "local", ')
            ->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('error.codigo', 'VALIDACION');
    }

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
