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
}
