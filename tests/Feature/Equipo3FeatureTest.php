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
        $this->postJson('/api/url-analysis', ['url' => 'https://a.com/' . str_repeat('a', 2100)])
            ->assertStatus(422)
            ->assertJsonValidationErrors('url');
    }
}