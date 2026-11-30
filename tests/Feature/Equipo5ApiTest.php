<?php

namespace Tests\Feature;

use Tests\TestCase;

class Equipo5ApiTest extends TestCase
{
    private string $endpoint = '/api/equipo-5/geometria/calcular';

    public function test_api_calcula_rectangulo(): void
    {
        $this->postJson($this->endpoint, [
            'figura' => 'rectangulo',
            'base' => 8,
            'altura' => 3,
        ])
            ->assertOk()
            ->assertJsonPath('exito', true)
            ->assertJsonPath('figura', 'rectangulo')
            ->assertJsonPath('resultado.area', 24)
            ->assertJsonPath('resultado.perimetro', 22);
    }

    public function test_api_acepta_dimensiones_maximas_del_rectangulo(): void
    {
        $this->postJson($this->endpoint, [
            'figura' => 'rectangulo',
            'base' => 10000,
            'altura' => 10000,
        ])
            ->assertOk()
            ->assertJsonPath('exito', true)
            ->assertJsonPath('resultado.area', 100000000)
            ->assertJsonPath('resultado.perimetro', 40000);
    }

    public function test_api_calcula_triangulo(): void
    {
        $this->postJson($this->endpoint, [
            'figura' => 'triangulo',
            'lado1' => 5,
            'lado2' => 5,
            'lado3' => 6,
        ])
            ->assertOk()
            ->assertJsonPath('exito', true)
            ->assertJsonPath('figura', 'triangulo')
            ->assertJsonPath('resultado.area', 12)
            ->assertJsonPath('resultado.perimetro', 16);
    }

    public function test_api_rechaza_triangulo_imposible(): void
    {
        $this->postJson($this->endpoint, [
            'figura' => 'triangulo',
            'lado1' => 1,
            'lado2' => 2,
            'lado3' => 3,
        ])
            ->assertStatus(422)
            ->assertJsonPath('exito', false)
            ->assertJsonPath(
                'mensaje',
                'Los lados no forman un triangulo valido.'
            );
    }

    // Parte de Yahir - Pruebas funcionales del circulo

    public function test_api_calcula_circulo(): void
    {
        $this->postJson($this->endpoint, [
            'figura' => 'circulo',
            'radio' => 5,
        ])
            ->assertOk()
            ->assertJsonPath('exito', true)
            ->assertJsonPath('figura', 'circulo')
            ->assertJsonPath('resultado.area', 78.5398)
            ->assertJsonPath('resultado.perimetro', 31.4159);
    }

    public function test_api_acepta_radio_maximo(): void
    {
        $this->postJson($this->endpoint, [
            'figura' => 'circulo',
            'radio' => 10000,
        ])
            ->assertOk()
            ->assertJsonPath('exito', true)
            ->assertJsonPath('resultado.area', 314159265.359)
            ->assertJsonPath('resultado.perimetro', 62831.8531);
    }

    public function test_api_rechaza_radio_cero(): void
    {
        $this->postJson($this->endpoint, [
            'figura' => 'circulo',
            'radio' => 0,
        ])
            ->assertStatus(422)
            ->assertJsonPath('exito', false);
    }

    public function test_api_rechaza_radio_faltante(): void
    {
        $this->postJson($this->endpoint, [
            'figura' => 'circulo',
        ])
            ->assertStatus(422)
            ->assertJsonPath('exito', false);
    }

    // Parte de Alan - Pruebas funcionales de figuras tridimensionales

    public function test_api_calcula_cubo(): void
    {
        $this->postJson($this->endpoint, [
            'figura' => 'cubo',
            'lado' => 2,
        ])
            ->assertOk()
            ->assertJsonPath('exito', true)
            ->assertJsonPath('figura', 'cubo')
            ->assertJsonPath('resultado.volumen', 8)
            ->assertJsonPath('resultado.area_superficial', 24);
    }

    public function test_api_calcula_esfera(): void
    {
        $this->postJson($this->endpoint, [
            'figura' => 'esfera',
            'radio' => 1,
        ])
            ->assertOk()
            ->assertJsonPath('exito', true)
            ->assertJsonPath('figura', 'esfera')
            ->assertJsonPath('resultado.volumen', 4.1888)
            ->assertJsonPath('resultado.area_superficial', 12.5664);
    }

    public function test_api_calcula_cilindro(): void
    {
        $this->postJson($this->endpoint, [
            'figura' => 'cilindro',
            'radio' => 2,
            'altura' => 3,
        ])
            ->assertOk()
            ->assertJsonPath('exito', true)
            ->assertJsonPath('figura', 'cilindro')
            ->assertJsonPath('resultado.volumen', 37.6991)
            ->assertJsonPath('resultado.area_superficial', 62.8319);
    }

    public function test_api_calcula_cono(): void
    {
        $this->postJson($this->endpoint, [
            'figura' => 'cono',
            'radio' => 4,
            'altura' => 3,
        ])
            ->assertOk()
            ->assertJsonPath('exito', true)
            ->assertJsonPath('figura', 'cono')
            ->assertJsonPath('resultado.volumen', 50.2655)
            ->assertJsonPath('resultado.area_superficial', 113.0973);
    }
}
