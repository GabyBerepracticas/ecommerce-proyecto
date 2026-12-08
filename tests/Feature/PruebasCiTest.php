<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Pruebas mínimas que ejecuta el pipeline de CI (GitHub Actions).
 * Adaptadas a este proyecto: el login es /login y usa los campos usuario/clave.
 */
class PruebasCiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_pagina_principal_responde_correctamente(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
    }

    public function test_pagina_login_responde_correctamente(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
    }

    public function test_dashboard_requiere_autenticacion(): void
    {
        $response = $this->get('/dashboard');

        $response->assertRedirect('/login');
    }

    public function test_login_incorrecto_muestra_error(): void
    {
        $response = $this->post('/login', [
            'usuario' => 'correo@incorrecto.com',
            'clave' => 'incorrecto',
        ]);

        $response->assertSessionHasErrors();
    }

}