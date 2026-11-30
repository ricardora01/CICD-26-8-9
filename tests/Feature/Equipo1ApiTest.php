<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Pruebas funcionales de la API del conversor de monedas (Equipo 1).
 */
class Equipo1ApiTest extends TestCase
{
    private const CONVERTIR = '/api/equipo-1/convertir';

    private const TASAS = '/api/equipo-1/tasas';

    // Base del equipo

    public function test_publica_las_tasas_y_reglas_del_conversor(): void
    {
        $this->getJson(self::TASAS)
            ->assertOk()
            ->assertExactJson([
                'success' => true,
                'data' => [
                    'monedas' => ['MXN', 'USD', 'EUR'],
                    'tasas_en_mxn' => [
                        'MXN' => '1.00',
                        'USD' => '18.50',
                        'EUR' => '20.00',
                    ],
                    'comision' => [
                        'porcentaje' => '1.5',
                        'minima_mxn' => '10.00',
                        'maxima_mxn' => '500.00',
                    ],
                    'limite_operacion_mxn' => '100000.00',
                ],
            ]);
    }

    // Integrante 1 (líder) · Axel Aaron Palacios Hernandez 23150311
    public function test_convertir_devuelve_200_con_el_resultado_completo(): void
    {
        $this->postJson(self::CONVERTIR, [
            'monto' => 100,
            'origen' => 'USD',
            'destino' => 'MXN',
        ])
            ->assertOk()
            ->assertExactJson([
                'success' => true,
                'data' => [
                    'origen' => 'USD',
                    'destino' => 'MXN',
                    'monto' => '100.00',
                    'tasa' => '18.500000',
                    'comision' => '1.50',
                    'monto_neto' => '98.50',
                    'monto_convertido' => '1822.25',
                ],
            ]);
    }

    public function test_acepta_el_monto_enviado_como_texto_numerico(): void
    {
        $this->postJson(self::CONVERTIR, [
            'monto' => '250.50',
            'origen' => 'MXN',
            'destino' => 'USD',
        ])
            ->assertOk()
            ->assertJsonPath('data.monto', '250.50')
            ->assertJsonPath('data.comision', '10.00')
            ->assertJsonPath('data.monto_neto', '240.50')
            ->assertJsonPath('data.monto_convertido', '13.00');
    }

    public function test_una_respuesta_exitosa_no_incluye_campos_de_error(): void
    {
        $this->postJson(self::CONVERTIR, [
            'monto' => 100,
            'origen' => 'EUR',
            'destino' => 'MXN',
        ])
            ->assertOk()
            ->assertHeader('Content-Type', 'application/json')
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.monto_convertido', '1970.00')
            ->assertJsonMissingPath('errors')
            ->assertJsonMissingPath('code')
            ->assertJsonMissingPath('message');
    }

    // Integrante 2 · José Alonso Mortera Sánchez 20151710


    public function test_acepta_el_monto_minimo_de_un_dolar(): void
    {
        $this->postJson(self::CONVERTIR, [
            'monto' => 1,
            'origen' => 'USD',
            'destino' => 'MXN',
        ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.monto', '1.00')
            ->assertJsonPath('data.comision', '0.54')
            ->assertJsonPath('data.monto_neto', '0.46')
            ->assertJsonPath('data.monto_convertido', '8.51');
    }

    public function test_acepta_el_monto_maximo_de_cien_mil_pesos(): void
    {
        $this->postJson(self::CONVERTIR, [
            'monto' => 100000,
            'origen' => 'MXN',
            'destino' => 'USD',
        ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.monto', '100000.00')
            ->assertJsonPath('data.comision', '500.00')
            ->assertJsonPath('data.monto_neto', '99500.00')
            ->assertJsonPath('data.monto_convertido', '5378.38');
    }

    public function test_rechaza_un_monto_superior_a_cien_mil_pesos(): void
    {
        $this->postJson(self::CONVERTIR, [
            'monto' => 100000.01,
            'origen' => 'MXN',
            'destino' => 'USD',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('monto');
    }

    public function test_acepta_un_monto_con_exactamente_dos_decimales(): void
    {
        $this->postJson(self::CONVERTIR, [
            'monto' => 1000.25,
            'origen' => 'MXN',
            'destino' => 'EUR',
        ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.monto', '1000.25')
            ->assertJsonPath('data.comision', '15.00')
            ->assertJsonPath('data.monto_neto', '985.25')
            ->assertJsonPath('data.monto_convertido', '49.26');
    }

    public function test_rechaza_un_monto_insuficiente_para_cubrir_la_comision(): void
    {
        $this->postJson(self::CONVERTIR, [
            'monto' => 1,
            'origen' => 'MXN',
            'destino' => 'USD',
        ])
            ->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonPath('code', 'MONTO_INSUFICIENTE');
    }


    // Integrante 3 · Macias Reynoso Jorge Eduardo 22150087
    public function test_rechaza_una_moneda_destino_no_soportada(): void
    {
        $this->postJson(self::CONVERTIR, [
            'monto' => 100,
            'origen' => 'USD',
            'destino' => 'JPY',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['destino']);
    }

    public function test_rechaza_una_conversion_que_supera_el_limite(): void
    {
        $this->postJson(self::CONVERTIR, [
            'monto' => 6000,
            'origen' => 'USD',
            'destino' => 'EUR',
        ])
            ->assertUnprocessable()
            ->assertJsonPath('code', 'LIMITE_EXCEDIDO');
    }
}
