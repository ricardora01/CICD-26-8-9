<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Equipo 2 - Pruebas funcionales del endpoint POST /api/equipo-2/cotizar-envio.
 *
 * Cada integrante agrega sus métodos DENTRO de su sección.
 * No borrar ni modificar pruebas de otros integrantes.
 */
class Equipo2ApiTest extends TestCase
{
    private const ENDPOINT = '/api/equipo-2/cotizar-envio';

    /**
     * Solicitud válida base: zona local, servicio estándar, un paquete de 2 kg
     * de 30x20x10 cm. Usa $cambios para sobrescribir o agregar campos.
     *
     * @param  array<string, mixed>  $cambios
     * @return array<string, mixed>
     */
    private function solicitud(array $cambios = []): array
    {
        return array_merge([
            'zona' => 'local',
            'servicio' => 'estandar',
            'paquetes' => [
                ['peso_kg' => 2, 'largo_cm' => 30, 'ancho_cm' => 20, 'alto_cm' => 10],
            ],
        ], $cambios);
    }

    // =====================================================================
    // Líder - Uso correcto y cálculos
    // =====================================================================

    public function test_responde_200_con_cotizacion_valida(): void
    {
        $this->postJson(self::ENDPOINT, $this->solicitud())
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.zona', 'local')
            ->assertJsonPath('data.servicio', 'estandar')
            ->assertJsonPath('data.total', 34.8);
    }

    // =====================================================================
    // Integrante 2 - Valores límite
    // =====================================================================

    // =====================================================================
    // Integrante 3 - Entradas inválidas
    // =====================================================================

    // =====================================================================
    // Integrante 4 - Reglas de negocio y abuso
    // =====================================================================

    // =====================================================================
    // Integrante 5 - Robustez y manejo de errores
    // =====================================================================
}
