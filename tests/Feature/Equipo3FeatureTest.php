<?php

namespace Tests\Feature;

use Tests\TestCase;

class Equipo3FeatureTest extends TestCase
{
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


    // ===== Néstor Rangel Reyes (22151140) - Valores límite =====

    // Límite máximo (max:2048): exactamente 2048 caracteres se acepta y se analiza
    public function test_url_with_2048_characters_is_accepted(): void
    {
        $url = 'https://example.com/' . str_repeat('a', 2028);
        $this->assertSame(2048, strlen($url));

        $this->postJson('/api/url-analysis', ['url' => $url])
            ->assertOk()
            ->assertJsonMissingValidationErrors('url')
            ->assertJsonPath('success', true)
            ->assertJsonPath('score', 0)
            ->assertJsonPath('is_malicious', false);
    }

    // Un carácter más del límite: se rechaza en la validación y no llega a analizarse
    public function test_url_with_2049_characters_is_rejected(): void
    {
        $url = 'https://example.com/' . str_repeat('a', 2029);
        $this->assertSame(2049, strlen($url));

        $this->postJson('/api/url-analysis', ['url' => $url])
            ->assertStatus(422)
            ->assertJsonValidationErrors('url')
            ->assertJsonMissingPath('score');
    }

    // Una cadena vacía se trata como campo faltante
    public function test_empty_url_is_rejected(): void
    {
        $this->postJson('/api/url-analysis', ['url' => ''])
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
}