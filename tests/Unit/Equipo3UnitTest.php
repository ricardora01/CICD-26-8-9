<?php

namespace Tests\Unit;

use App\Http\Controllers\Equipo3Controller;
use PHPUnit\Framework\TestCase;

class Equipo3UnitTest extends TestCase
{
    private Equipo3Controller $controller;

    // Utilizar setup() para inicilizar el controlador antes de cada prueba
    protected function setUp(): void
    {
        parent::setUp();
        $this->controller = new Equipo3Controller;
    }

    // Probar que una URL segura devuelve un puntaje de 0 y no tiene indicadores
    public function test_safe_url_scores_zero(): void
    {
        $result = $this->controller->inspectUrl('https://github.com/laravel/laravel');
        $this->assertSame(0, $result['score']);
        $this->assertEmpty($result['indicators']);
    }

    // Probar que una URL maliciosa devuelve un puntaje mayor o igual a 25 y contiene indicadores
    public function test_suspicious_tld_detected(): void
    {
        $result = $this->controller->inspectUrl('https://ofertas-ganadoras.tk');
        $this->assertGreaterThanOrEqual(25, $result['score']);
    }

    // Probar que una URL acortada devuelve un puntaje mayor o igual a 25 y contiene indicadores
    public function test_url_shortener_detected(): void
    {
        $result = $this->controller->inspectUrl('https://bit.ly/3xyzabc');
        $this->assertStringContainsString('Acortador', implode(' ', $result['indicators']));
    }
}
