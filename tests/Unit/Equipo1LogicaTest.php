<?php

namespace Tests\Unit;

use App\Services\Equipo1\ConversionRechazadaException;
use App\Services\Equipo1\ConversorMonedas;
use PHPUnit\Framework\TestCase;

class Equipo1LogicaTest extends TestCase
{
    private ConversorMonedas $conversor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->conversor = new ConversorMonedas;
    }

    public function test_las_monedas_soportadas_son_mxn_usd_y_eur(): void
    {
        $this->assertSame(['MXN', 'USD', 'EUR'], ConversorMonedas::MONEDAS);

        foreach (ConversorMonedas::MONEDAS as $moneda) {
            $this->assertTrue($this->conversor->esMonedaSoportada($moneda));
        }
    }

    public function test_una_excepcion_de_rechazo_conserva_su_codigo_y_mensaje(): void
    {
        $excepcion = new ConversionRechazadaException(
            ConversionRechazadaException::LIMITE_EXCEDIDO,
            'Mensaje de prueba',
        );

        $this->assertSame('LIMITE_EXCEDIDO', $excepcion->codigo());
        $this->assertSame('Mensaje de prueba', $excepcion->getMessage());
    }

    // Integrante 1 (líder) · Axel Aaron Palacios Hernandez 23150311

    // Integrante 2 · José Alonso Mortera Sánchez 20151710


    public function test_aplica_la_comision_minima_en_dolares(): void
    {
        $comision = $this->conversor->calcularComision(1, 'USD');

        $this->assertSame(54, $comision);
    }

    public function test_la_comision_alcanza_el_maximo_en_el_umbral_exacto(): void
    {
        $comisionAnterior = $this->conversor->calcularComision(3333299, 'MXN');
        $comisionMaxima = $this->conversor->calcularComision(3333300, 'MXN');

        $this->assertSame(49999, $comisionAnterior);
        $this->assertSame(50000, $comisionMaxima);
    }

    public function test_acepta_una_operacion_en_el_limite_maximo(): void
    {
        $resultado = $this->conversor->convertir(10000000, 'MXN', 'USD');

        $this->assertSame('100000.00', $resultado['monto']);
        $this->assertSame('500.00', $resultado['comision']);
        $this->assertSame('99500.00', $resultado['monto_neto']);
        $this->assertSame('5378.38', $resultado['monto_convertido']);
    }


    // Integrante 3 · Macias Reynoso Jorge Eduardo 22150087
    public function test_calcula_la_comision_porcentual(): void
    {
        $resultado = $this->conversor->calcularComision(
            10000,
            'MXN'
        );

        $this->assertSame(1000, $resultado);
    }

    public function test_calcula_la_comision_maxima(): void
    {
        $resultado = $this->conversor->calcularComision(
            5000000,
            'MXN'
        );

        $this->assertSame(50000, $resultado);
    }
}
