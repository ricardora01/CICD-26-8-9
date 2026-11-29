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

    // ===== Pruebas de Juan Carlos =====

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

    // ===== Pruebas de Gael =====

    // Un host que es una dirección IP se penaliza (+35) y se reporta en los indicadores.
    public function test_22151173_host_ip_detectado(): void
    {
        $result = $this->controller->inspectUrl('http://192.168.0.1');
        $this->assertContains('El host es una dirección IP', $result['indicators']);
        $this->assertGreaterThanOrEqual(35, $result['score']);
    }

    // Una cadena que no es una URL válida devuelve el puntaje máximo de riesgo (100).
    public function test_22151173_url_invalida_puntaje_100(): void
    {
        $result = $this->controller->inspectUrl('esto-no-es-una-url');
        $this->assertSame(100, $result['score']);
    }

    // ===== Pruebas de Néstor =====

    // Punycode: mismo largo, etiquetas y guiones; solo cambia xn--, deben diferir 30 puntos
    public function test_punycode_domain_adds_exactly_30_points(): void
    {
        $conPunycode = $this->controller->inspectUrl('https://xn--abc.com');
        $sinPunycode = $this->controller->inspectUrl('https://ab--abc.com');

        $this->assertSame(30, $conPunycode['score'] - $sinPunycode['score']);
        $this->assertContains('Dominio punycode)', $conPunycode['indicators']);
    }

    // Límite de subdominios: la regla es "más de 3", así que 3 etiquetas NO deben sumar
    public function test_host_with_three_labels_is_not_penalized(): void
    {
        $dosEtiquetas = $this->controller->inspectUrl('https://example.com');
        $tresEtiquetas = $this->controller->inspectUrl('https://b.example.com');

        $this->assertSame($dosEtiquetas['score'], $tresEtiquetas['score']);
        $this->assertEmpty($tresEtiquetas['indicators']);
    }

    // Límite de subdominios: 4 etiquetas ya rebasa la regla y debe sumar 20
    public function test_host_with_four_labels_adds_20_points(): void
    {
        $tresEtiquetas = $this->controller->inspectUrl('https://b.example.com');
        $cuatroEtiquetas = $this->controller->inspectUrl('https://a.b.example.com');

        $this->assertSame(20, $cuatroEtiquetas['score'] - $tresEtiquetas['score']);
        $this->assertContains('Exceso de subdominios (4)', $cuatroEtiquetas['indicators']);
    }

    // ===== Pruebas de Joshua =====
    /** Dataset parametrizado de URLs legítimas (evitar falsos positivos) */
    public function test_22151238_arroba_antes_del_host(): void
    {
        $result = $this->controller->inspectUrl('https://usuario@ejemplo.com');
        $this->assertSame(25, $result['score']);
        $this->assertContains(
            "Carácter '@' antes del host (enmascaramiento)",
            $result['indicators']
        );
    }

    // Puerto no estándar suma 10 y reporta el número de puerto
    public function test_22151238_puerto_no_estandar(): void
    {
        $result = $this->controller->inspectUrl('https://ejemplo.com:8080/');
        $this->assertSame(10, $result['score']);
        $this->assertContains('Puerto no estándar: 8080', $result['indicators']);
    }

    // ===== Pruebas de Victor Emiliano =====

    // Palabra sospechosa detectada en los parámetros de consulta (+8 puntos) y se reporta en los indicadores.
    public function test_phishing_keyword_in_query_adds_8_points(): void
    {
        $result = $this->controller->inspectUrl(
            'https://example.com/?action=verify'
        );

        $this->assertSame(8, $result['score']);
        $this->assertContains(
            "Palabra sensible en la ruta: 'verify'",
            $result['indicators']
        );
    }

    // Cantidad de parámetros en la consulta sospechosa detectada (+10 puntos) y se reporta en los indicadores.
    public function test_six_query_parameters_add_10_points(): void
    {
        $result = $this->controller->inspectUrl(
            'https://example.com/?a=1&b=2&c=3&d=4&e=5&f=6'
        );

        $this->assertSame(10, $result['score']);
        $this->assertContains(
            'Exceso de parámetros en query (6)',
            $result['indicators']
        );
    }

    // Aunque se acumulen muchos indicadores, el resultado nunca supera el puntaje máximo de riesgo (100).
    public function test_score_is_limited_to_100(): void
    {
        $result = $this->controller->inspectUrl(
            'http://192.168.0.1.a.b-c-d.xyz:8080/login/verify/account/password?x=1&y=2&z=3&a=4&b=5&c=6'
        );

        $this->assertSame(100, $result['score']);
        $this->assertLessThanOrEqual(100, $result['score']);
    }

    // ===== Pruebas de Victor Emiliano =====

    // Palabra sospechosa detectada en los parámetros de consulta (+8 puntos) y se reporta en los indicadores.
    public function test_phishing_keyword_in_query_adds_8_points(): void
    {
        $result = $this->controller->inspectUrl(
            'https://example.com/?action=verify'
        );

        $this->assertSame(8, $result['score']);
        $this->assertContains(
            "Palabra sensible en la ruta: 'verify'",
            $result['indicators']
        );
    }

    // Cantidad de parámetros en la consulta sospechosa detectada (+10 puntos) y se reporta en los indicadores.
    public function test_six_query_parameters_add_10_points(): void
    {
        $result = $this->controller->inspectUrl(
            'https://example.com/?a=1&b=2&c=3&d=4&e=5&f=6'
        );

        $this->assertSame(10, $result['score']);
        $this->assertContains(
            'Exceso de parámetros en query (6)',
            $result['indicators']
        );
    }

    // Aunque se acumulen muchos indicadores, el resultado nunca supera el puntaje máximo de riesgo (100).
    public function test_score_is_limited_to_100(): void
    {
        $result = $this->controller->inspectUrl(
            'http://192.168.0.1.a.b-c-d.xyz:8080/login/verify/account/password?x=1&y=2&z=3&a=4&b=5&c=6'
        );

        $this->assertSame(100, $result['score']);
        $this->assertLessThanOrEqual(100, $result['score']);
    }

}
