<?php

namespace Tests\Feature;

use App\Mail\CodigoVerificacionMail;
use App\Mail\VentaValidadaCompradorMail;
use App\Mail\VentaValidadaVendedorMail;
use App\Models\Producto;
use App\Models\Usuario;
use App\Models\Venta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class DobleFactorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Mail::fake();
    }

    /** Hace el paso 1 del login y devuelve el código enviado por correo. */
    private function loginPaso1(Usuario $usuario, string $clave = '123'): string
    {
        $this->post('/login', ['usuario' => $usuario->usuario, 'clave' => $clave])
            ->assertRedirect('/verificar-codigo');

        $codigo = null;
        Mail::assertSent(CodigoVerificacionMail::class, function (CodigoVerificacionMail $mail) use (&$codigo) {
            $codigo = $mail->codigo;

            return true;
        });

        return $codigo;
    }

    public function test_credenciales_correctas_envian_codigo_pero_no_inician_sesion(): void
    {
        $usuario = Usuario::factory()->conNombre('Juan', 'Lopez')->cliente()->create();

        $codigo = $this->loginPaso1($usuario);

        $this->assertMatchesRegularExpression('/^\d{6}$/', $codigo);
        $this->assertGuest();
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_se_puede_entrar_con_usuario_o_con_correo(): void
    {
        $usuario = Usuario::factory()->conNombre('Juan', 'Lopez')->cliente()->create();

        $this->post('/login', ['usuario' => $usuario->correo, 'clave' => '123'])
            ->assertRedirect('/verificar-codigo');
    }

    public function test_codigo_correcto_inicia_sesion(): void
    {
        $usuario = Usuario::factory()->conNombre('Juan', 'Lopez')->cliente()->create();
        $codigo = $this->loginPaso1($usuario);

        $this->post('/verificar-codigo', ['codigo' => $codigo])->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($usuario);
    }

    public function test_codigo_incorrecto_no_inicia_sesion(): void
    {
        $usuario = Usuario::factory()->conNombre('Juan', 'Lopez')->cliente()->create();
        $codigo = $this->loginPaso1($usuario);
        $malo = $codigo === '000000' ? '111111' : '000000';

        $this->post('/verificar-codigo', ['codigo' => $malo])->assertSessionHasErrors('codigo');

        $this->assertGuest();
    }

    public function test_codigo_expira_a_los_5_minutos(): void
    {
        $usuario = Usuario::factory()->conNombre('Juan', 'Lopez')->cliente()->create();
        $codigo = $this->loginPaso1($usuario);

        $this->travel(6)->minutes();

        $this->post('/verificar-codigo', ['codigo' => $codigo])->assertSessionHasErrors('codigo');

        $this->assertGuest();
    }

    public function test_codigo_es_de_un_solo_uso(): void
    {
        $usuario = Usuario::factory()->conNombre('Juan', 'Lopez')->cliente()->create();
        $codigo = $this->loginPaso1($usuario);

        $this->post('/verificar-codigo', ['codigo' => $codigo])->assertRedirect('/dashboard');
        $this->post('/logout');

        // Con el código ya usado no hay verificación pendiente
        $this->post('/verificar-codigo', ['codigo' => $codigo])->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_clave_incorrecta_no_envia_codigo(): void
    {
        $usuario = Usuario::factory()->conNombre('Juan', 'Lopez')->cliente()->create();

        $this->post('/login', ['usuario' => $usuario->usuario, 'clave' => 'mala'])
            ->assertSessionHasErrors('usuario');

        Mail::assertNothingSent();
        $this->assertGuest();
    }

    public function test_validar_venta_envia_correo_al_vendedor_y_al_comprador(): void
    {
        $gerente = Usuario::factory()->conNombre('Mario', 'Sanchez')->gerente()->create();
        $vendedor = Usuario::factory()->conNombre('Pedro', 'Martinez')->cliente()->create();
        $comprador = Usuario::factory()->conNombre('Maria', 'Martinez')->cliente()->create();
        $producto = Producto::create([
            'nombre' => 'Mouse', 'precio' => 100, 'existencia' => 5, 'usuario_id' => $vendedor->id,
        ]);
        $venta = Venta::create([
            'producto_id' => $producto->id,
            'vendedor_id' => $vendedor->id,
            'cliente_id' => $comprador->id,
            'fecha' => now()->toDateString(),
            'total' => 100,
            'ticket' => 'ticket.png',
        ]);

        $this->actingAs($gerente)->post("/ventas/{$venta->id}/validar")->assertRedirect("/ventas/{$venta->id}");

        $this->assertTrue($venta->fresh()->estaValidada());
        Mail::assertSent(VentaValidadaVendedorMail::class, fn ($m) => $m->hasTo($vendedor->correo));
        Mail::assertSent(VentaValidadaCompradorMail::class, fn ($m) => $m->hasTo($comprador->correo));
    }
}