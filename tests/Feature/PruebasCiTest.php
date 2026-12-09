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

    public function test_registro_se_almacena_en_base_de_datos(): void
    {
        $response = $this->post('/registro', [
            'nombre' => 'Nuevo',
            'apellidos' => 'Cliente',
            'usuario' => 'nuevocliente',
            'correo' => 'nuevo@correo.com',
            'clave' => 'Clave1234',
            'clave_confirmation' => 'Clave1234',
        ]);

        $response->assertRedirect('/login');

        $this->assertDatabaseHas('usuarios', [
            'usuario' => 'nuevocliente',
            'correo' => 'nuevo@correo.com',
            'rol' => 'cliente',
        ]);
    }

    public function test_producto_se_almacena_en_base_de_datos(): void
    {
        $cliente = Usuario::factory()->conNombre('Pedro', 'Martinez')->cliente()->create();
        $categoria = Categoria::create(['nombre' => 'Computación']);

        $response = $this->actingAs($cliente)->post('/productos', [
            'nombre' => 'Teclado',
            'descripcion' => 'Teclado mecánico retroiluminado',
            'precio' => 500,
            'existencia' => 10,
            'categorias' => [$categoria->id],
        ]);

        $response->assertRedirect('/productos');

        $this->assertDatabaseHas('productos', [
            'nombre' => 'Teclado',
            'usuario_id' => $cliente->id,
        ]);
    }

    public function test_usuario_autenticado_puede_acceder_al_dashboard(): void
    {
        $usuario = Usuario::factory()->conNombre('Juan', 'Lopez')->cliente()->create();

        $response = $this->actingAs($usuario)->get('/dashboard');

        $response->assertStatus(200);
    }
}