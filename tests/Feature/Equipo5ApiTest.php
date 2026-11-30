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
}
