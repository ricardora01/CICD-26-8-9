<?php

namespace Tests\Feature;

use Tests\TestCase;

class Equipo3FeatureTest extends TestCase
{
    // ===== Pruebas de Juan Carlos =====

    // Probar que el endpoint requiere un parámetro 'url' y devuelve un error 422 si no se proporciona
    public function test_endpoint_requires_url(): void
    {
        $this->postJson('/api/url-analysis', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors('url');
    }

    // Probar que una URL maliciosa devuelve un error 422 y contiene indicadores de riesgo
    public function test_malicious_url_returns_422(): void
    {
        $this->postJson('/api/url-analysis', [
            'url' => 'http://paypal-verify-account.tk/login?confirm=1&alert=2&secure=3&update=4&password=5&verify=6',
        ])
            ->assertStatus(422)
            ->assertJsonFragment(['is_malicious' => true, 'risk_level' => 'high']);
    }

    // ===== Pruebas de Gael =====

    // Uso correcto: una URL segura responde 200 y no se marca como maliciosa.
    public function test_22151173_url_segura_responde_200(): void
    {
        $this->postJson('/api/url-analysis', ['url' => 'https://www.google.com'])
            ->assertStatus(200)
            ->assertJsonPath('is_malicious', false);
    }

    // Valor límite: una url de más de 2048 caracteres se rechaza por validación (422).
    public function test_22151173_url_demasiado_larga_422(): void
    {
        $this->postJson('/api/url-analysis', ['url' => 'https://a.com/'.str_repeat('a', 2100)])
            ->assertStatus(422)
            ->assertJsonValidationErrors('url');
    }

    // ===== Pruebas de Néstor =====

    // Límite máximo (max:2048): exactamente 2048 caracteres todavía se acepta y se analiza
    public function test_url_with_exactly_2048_characters_is_accepted(): void
    {
        $url = 'https://example.com/'.str_repeat('a', 2028);
        $this->assertSame(2048, strlen($url));

        $this->postJson('/api/url-analysis', ['url' => $url])
            ->assertOk()
            ->assertJsonMissingValidationErrors('url')
            ->assertJsonPath('success', true)
            ->assertJsonPath('score', 0)
            ->assertJsonPath('is_malicious', false);
    }

    // Límite de riesgo medio: http (+15) y 2 guiones (+15) dan 30 exactos -> medium, 200 y no maliciosa
    public function test_score_of_exactly_30_is_medium_risk_and_not_malicious(): void
    {
        $this->postJson('/api/url-analysis', ['url' => 'http://mi-sitio-web.com'])
            ->assertOk()
            ->assertJsonPath('score', 30)
            ->assertJsonPath('risk_level', 'medium')
            ->assertJsonPath('is_malicious', false);
    }

    // Tipo incorrecto: la URL debe ser texto; un número se rechaza por la regla 'string'
    public function test_url_as_number_is_rejected(): void
    {
        $this->postJson('/api/url-analysis', ['url' => 12345])
            ->assertStatus(422)
            ->assertJsonValidationErrors('url')
            ->assertJsonMissingPath('score');
    }

    // Solo espacios: Laravel los recorta y queda vacío, así que tampoco debe pasar
    public function test_url_with_only_spaces_is_rejected(): void
    {
        $this->postJson('/api/url-analysis', ['url' => '     '])
            ->assertStatus(422)
            ->assertJsonValidationErrors('url')
            ->assertJsonMissingPath('score');
    }

    // ===== Pruebas de Joshua =====

    // el host real es real.tk, así que marca @ y tld, pero NO 'host es IP'
    public function test_22151238_ip_en_userinfo_no_marca_host_ip(): void
    {
        $this->postJson('/api/url-analysis', ['url' => 'http://192.168.0.1@real.tk/login'])
            ->assertStatus(422)
            ->assertJsonFragment(["Carácter '@' antes del host (enmascaramiento)"])
            ->assertJsonMissing(['El host es una dirección IP']);
    }

    // La respuesta hace eco de la URL enviada en el campo 'url'
    public function test_22151238_respuesta_refleja_url_enviada(): void
    {
        $this->postJson('/api/url-analysis', ['url' => 'https://ejemplo.com'])
            ->assertOk()
            ->assertJsonPath('url', 'https://ejemplo.com')
            ->assertJsonPath('success', true);
    }

    // ===== Pruebas de Victor Emiliano =====

    // Tipo de entrada incorrecta: la URL debe ser texto; un arreglo es rechazado y no se ejecuta análisis.
    public function test_url_as_array_is_rejected(): void
    {
        $this->postJson('/api/url-analysis', [
            'url' => ['https://example.com'],
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('url')
            ->assertJsonMissingPath('score');
    }

    // Tipo de entrada incorrecta: la URL debe ser texto; un valor booleano es rechazado y no se ejecuta análisis.
    public function test_url_as_boolean_is_rejected(): void
    {
        $this->postJson('/api/url-analysis', [
            'url' => true,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('url')
            ->assertJsonMissingPath('score');
    }

    // Probar que el endpoint no revele informacion de debug sensible (rutas internas, excepciones o detalles del código fuente).
    public function test_response_does_not_expose_debug_information(): void
    {
        $response = $this->postJson('/api/url-analysis', [
            'url' => 'https://example.com',
        ]);

        $response->assertOk();

        $this->assertDoesNotMatchRegularExpression(
            '/(Stack trace|vendor\/laravel|app\/Http\/Controllers)/i',
            $response->getContent()
        );
    }

    // ===== Pruebas de Victor Emiliano =====

    // Tipo de entrada incorrecta: la URL debe ser texto; un arreglo es rechazado y no se ejecuta análisis.
    public function test_url_as_array_is_rejected(): void
    {
        $this->postJson('/api/url-analysis', [
            'url' => ['https://example.com'],
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('url')
            ->assertJsonMissingPath('score');
    }

    // Tipo de entrada incorrecta: la URL debe ser texto; un valor booleano es rechazado y no se ejecuta análisis.
    public function test_url_as_boolean_is_rejected(): void
    {
        $this->postJson('/api/url-analysis', [
            'url' => true,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('url')
            ->assertJsonMissingPath('score');
    }

    // Probar que el endpoint no revele informacion de debug sensible (rutas internas, excepciones o detalles del código fuente).
    public function test_response_does_not_expose_debug_information(): void
    {
        $response = $this->postJson('/api/url-analysis', [
            'url' => 'https://example.com',
        ]);

        $response->assertOk();

        $this->assertDoesNotMatchRegularExpression(
            '/(Stack trace|vendor\/laravel|app\/Http\/Controllers)/i',
            $response->getContent()
        );
    }

}
