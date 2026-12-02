<?php

namespace Tests\Unit;

use App\Http\Controllers\Equipo5Controller;
use PHPUnit\Framework\TestCase;

class Equipo5LogicaTest extends TestCase
{
    public function test_rectangulo_calcula_area_y_perimetro(): void
    {
        $controlador = new Equipo5Controller;

        $resultado = $controlador->resolver([
            'figura' => 'rectangulo',
            'base' => 4,
            'altura' => 6,
        ]);

        $this->assertSame('rectangulo', $resultado['figura']);
        $this->assertSame(24.0, $resultado['resultado']['area']);
        $this->assertSame(20.0, $resultado['resultado']['perimetro']);
    }

    public function test_rectangulo_acepta_dimensiones_decimales(): void
    {
        $controlador = new Equipo5Controller;

        $resultado = $controlador->resolver([
            'figura' => 'rectangulo',
            'base' => 2.5,
            'altura' => 4.2,
        ]);

        $this->assertSame(10.5, $resultado['resultado']['area']);
        $this->assertSame(13.4, $resultado['resultado']['perimetro']);
    }

    public function test_triangulo_calcula_area_y_perimetro(): void
    {
        $controlador = new Equipo5Controller;

        $resultado = $controlador->resolver([
            'figura' => 'triangulo',
            'lado1' => 3,
            'lado2' => 4,
            'lado3' => 5,
        ]);

        $this->assertSame('triangulo', $resultado['figura']);
        $this->assertSame(6.0, $resultado['resultado']['area']);
        $this->assertSame(12.0, $resultado['resultado']['perimetro']);
    }

    public function test_triangulo_equilatero_calcula_correctamente(): void
    {
        $controlador = new Equipo5Controller;

        $resultado = $controlador->resolver([
            'figura' => 'triangulo',
            'lado1' => 6,
            'lado2' => 6,
            'lado3' => 6,
        ]);

        $this->assertSame(15.5885, $resultado['resultado']['area']);
        $this->assertSame(18.0, $resultado['resultado']['perimetro']);
    }

    // Parte de Yahir - Pruebas unitarias del circulo

    public function test_circulo_con_radio_uno(): void
    {
        $controlador = new Equipo5Controller;

        $resultado = $controlador->resolver([
            'figura' => 'circulo',
            'radio' => 1,
        ]);

        $this->assertSame(3.1416, $resultado['resultado']['area']);
        $this->assertSame(6.2832, $resultado['resultado']['perimetro']);
    }

    public function test_circulo_con_radio_dos(): void
    {
        $controlador = new Equipo5Controller;

        $resultado = $controlador->resolver([
            'figura' => 'circulo',
            'radio' => 2,
        ]);

        $this->assertSame(12.5664, $resultado['resultado']['area']);
        $this->assertSame(12.5664, $resultado['resultado']['perimetro']);
    }

    public function test_circulo_con_radio_decimal(): void
    {
        $controlador = new Equipo5Controller;

        $resultado = $controlador->resolver([
            'figura' => 'circulo',
            'radio' => 0.5,
        ]);

        $this->assertSame(0.7854, $resultado['resultado']['area']);
        $this->assertSame(3.1416, $resultado['resultado']['perimetro']);
    }

    public function test_circulo_con_radio_minimo(): void
    {
        $controlador = new Equipo5Controller;

        $resultado = $controlador->resolver([
            'figura' => 'circulo',
            'radio' => 0.1,
        ]);

        $this->assertSame(0.0314, $resultado['resultado']['area']);
        $this->assertSame(0.6283, $resultado['resultado']['perimetro']);
    }

    // Parte de Alan - Pruebas unitarias de figuras tridimensionales

    public function test_cubo_calcula_volumen_y_superficie(): void
    {
        $controlador = new Equipo5Controller;

        $resultado = $controlador->resolver([
            'figura' => 'cubo',
            'lado' => 3,
        ]);

        $this->assertSame(27.0, $resultado['resultado']['volumen']);
        $this->assertSame(54.0, $resultado['resultado']['area_superficial']);
    }

    public function test_esfera_calcula_volumen_y_superficie(): void
    {
        $controlador = new Equipo5Controller;

        $resultado = $controlador->resolver([
            'figura' => 'esfera',
            'radio' => 3,
        ]);

        $this->assertSame(113.0973, $resultado['resultado']['volumen']);
        $this->assertSame(113.0973, $resultado['resultado']['area_superficial']);
    }

    public function test_cilindro_calcula_volumen_y_superficie(): void
    {
        $controlador = new Equipo5Controller;

        $resultado = $controlador->resolver([
            'figura' => 'cilindro',
            'radio' => 3,
            'altura' => 5,
        ]);

        $this->assertSame(141.3717, $resultado['resultado']['volumen']);
        $this->assertSame(150.7964, $resultado['resultado']['area_superficial']);
    }

    public function test_cono_calcula_volumen_y_superficie(): void
    {
        $controlador = new Equipo5Controller;

        $resultado = $controlador->resolver([
            'figura' => 'cono',
            'radio' => 3,
            'altura' => 4,
        ]);

        $this->assertSame(37.6991, $resultado['resultado']['volumen']);
        $this->assertSame(75.3982, $resultado['resultado']['area_superficial']);
    }

    // Parte de Alvim - Pruebas unitarias de seguridad

    public function test_rechaza_dimension_booleana(): void
    {
        $controlador = new Equipo5Controller;

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('El campo altura debe ser numerico.');

        $controlador->resolver([
            'figura' => 'cilindro',
            'radio' => 3,
            'altura' => true,
        ]);
    }

    public function test_rechaza_dimension_nula(): void
    {
        $controlador = new Equipo5Controller;

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('El campo radio debe ser numerico.');

        $controlador->resolver([
            'figura' => 'esfera',
            'radio' => null,
        ]);
    }

    public function test_rechaza_dimension_superior_al_maximo(): void
    {
        $controlador = new Equipo5Controller;

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('El campo lado debe estar entre 0.1 y 10000.');

        $controlador->resolver([
            'figura' => 'cubo',
            'lado' => 10001,
        ]);
    }

    public function test_rechaza_figura_como_arreglo(): void
    {
        $controlador = new Equipo5Controller;

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Debe proporcionar una figura valida.');

        $controlador->resolver([
            'figura' => ['circulo'],
            'radio' => 5,
        ]);
    }

    // Parte de Casillas - Pruebas unitarias de validacion

    public function test_rechaza_figura_no_permitida(): void
    {
        $controlador = new Equipo5Controller;

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Figura geometrica no permitida.');

        $controlador->resolver([
            'figura' => 'pentagono',
        ]);
    }

    public function test_rechaza_dimension_negativa(): void
    {
        $controlador = new Equipo5Controller;

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('El campo lado debe estar entre 0.1 y 10000.');

        $controlador->resolver([
            'figura' => 'cubo',
            'lado' => -5,
        ]);
    }

    public function test_rechaza_dimension_no_numerica(): void
    {
        $controlador = new Equipo5Controller;

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('El campo base debe ser numerico.');

        $controlador->resolver([
            'figura' => 'rectangulo',
            'base' => 'hola',
            'altura' => 5,
        ]);
    }

    public function test_rechaza_dimension_obligatoria_faltante(): void
    {
        $controlador = new Equipo5Controller;

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('El campo altura debe ser numerico.');

        $controlador->resolver([
            'figura' => 'cono',
            'radio' => 3,
        ]);
    }
}
