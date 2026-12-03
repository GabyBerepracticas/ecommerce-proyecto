<?php

namespace Tests\Feature;

use App\Mail\CodigoVerificacionMail;
use App\Models\CodigoVerificacion;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Mockery;
use Tests\TestCase;

class ValidacionYBitacoraTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Mail::fake();
    }

    /** Intercepta la bitácora "autenticacion" y deja pasar los demás niveles. */
    private function espiarBitacora(): void
    {
        Log::shouldReceive('channel')->with('autenticacion')->andReturnSelf();
        Log::shouldReceive('info')->andReturnNull()->byDefault();
        Log::shouldReceive('warning')->andReturnNull()->byDefault();
        Log::shouldReceive('error')->andReturnNull()->byDefault();
    }

    private function codigoEnviado(): string
    {
        $codigo = null;
        Mail::assertSent(CodigoVerificacionMail::class, function ($mail) use (&$codigo) {
            $codigo = $mail->codigo;

            return true;
        });

        return $codigo;
    }

    // ---------------------------------------------------------------- Bitácoras

    public function test_bitacora_usuario_no_encontrado(): void
    {
        $this->espiarBitacora();
        Log::shouldReceive('warning')->once()->with('Login fallido: usuario no encontrado', Mockery::type('array'));

        $this->post('/login', ['usuario' => 'noexiste', 'clave' => 'cualquiera1'])->assertSessionHasErrors('usuario');
    }

    public function test_bitacora_contrasena_incorrecta(): void
    {
        $usuario = Usuario::factory()->conNombre('Juan', 'Lopez')->cliente()->create();

        $this->espiarBitacora();
        Log::shouldReceive('warning')->once()->with('Login fallido: contraseña incorrecta', Mockery::type('array'));

        $this->post('/login', ['usuario' => $usuario->usuario, 'clave' => 'incorrecta1'])->assertSessionHasErrors('usuario');
    }

    public function test_bitacora_token_invalido(): void
    {
        $usuario = Usuario::factory()->conNombre('Juan', 'Lopez')->cliente()->create();

        $this->espiarBitacora();
        Log::shouldReceive('warning')->once()->with('Login fallido: token inválido', Mockery::type('array'));

        $this->post('/login', ['usuario' => $usuario->usuario, 'clave' => '123']);
        $codigo = $this->codigoEnviado();
        $malo = $codigo === '000000' ? '111111' : '000000';

        $this->post('/verificar-codigo', ['codigo' => $malo])->assertSessionHasErrors('codigo');
    }

    public function test_bitacora_token_expirado(): void
    {
        $usuario = Usuario::factory()->conNombre('Juan', 'Lopez')->cliente()->create();

        $this->espiarBitacora();
        Log::shouldReceive('warning')->once()->with('Login fallido: token expirado', Mockery::type('array'));

        $this->post('/login', ['usuario' => $usuario->usuario, 'clave' => '123']);
        $codigo = $this->codigoEnviado();

        $this->travel(6)->minutes();

        $this->post('/verificar-codigo', ['codigo' => $codigo])->assertSessionHasErrors('codigo');
    }

    public function test_bitacora_login_correcto(): void
    {
        $usuario = Usuario::factory()->conNombre('Juan', 'Lopez')->cliente()->create();

        $this->espiarBitacora();
        Log::shouldReceive('info')->once()->with('Login correcto', Mockery::type('array'));

        $this->post('/login', ['usuario' => $usuario->usuario, 'clave' => '123']);
        $codigo = $this->codigoEnviado();

        $this->post('/verificar-codigo', ['codigo' => $codigo])->assertRedirect('/dashboard');
    }

    // ------------------------------------------------------ Código OTP en la BD

    public function test_el_codigo_se_guarda_hasheado_con_expiracion_de_5_minutos(): void
    {
        $usuario = Usuario::factory()->conNombre('Juan', 'Lopez')->cliente()->create();

        $this->post('/login', ['usuario' => $usuario->usuario, 'clave' => '123']);
        $codigo = $this->codigoEnviado();

        $registro = CodigoVerificacion::where('usuario_id', $usuario->id)->firstOrFail();

        $this->assertNotSame($codigo, $registro->codigo);      // no está en texto plano
        $this->assertTrue($registro->coincideCon($codigo));
        $this->assertEqualsWithDelta(5, now()->diffInMinutes($registro->expira_en, true), 1);
    }

    // ------------------------------------------------------------- Validaciones

    public function test_registro_con_datos_invalidos_muestra_mensajes_personalizados(): void
    {
        $this->from('/registro')
            ->followingRedirects()
            ->post('/registro', [
                'nombre' => 'J0an',
                'apellidos' => '',
                'usuario' => 'a b',
                'correo' => 'no-es-correo',
                'clave' => 'abcdefgh',
                'clave_confirmation' => 'otra',
            ])
            ->assertSee('El nombre solo puede contener letras')
            ->assertSee('Escribe tus apellidos.')
            ->assertSee('El usuario solo puede tener letras, números')
            ->assertSee('Escribe un correo con formato válido')
            ->assertSee('La contraseña debe incluir al menos una letra y un número.');

        $this->assertSame(0, Usuario::count());
    }

    public function test_registro_con_confirmacion_de_contrasena_distinta_muestra_su_mensaje(): void
    {
        // El campo muestra solo el primer error, así que aquí la contraseña es válida
        // y lo único incorrecto es la confirmación.
        $this->from('/registro')
            ->followingRedirects()
            ->post('/registro', [
                'nombre' => 'Juan',
                'apellidos' => 'Lopez',
                'usuario' => 'juanlopez',
                'correo' => 'juan@correo.com',
                'clave' => 'Clave1234',
                'clave_confirmation' => 'Otra12345',
            ])
            ->assertSee('La confirmación de la contraseña no coincide.');

        $this->assertSame(0, Usuario::count());
    }

    public function test_producto_con_datos_invalidos_no_se_guarda(): void
    {
        $cliente = Usuario::factory()->conNombre('Pedro', 'Martinez')->cliente()->create();

        $this->actingAs($cliente)
            ->post('/productos', [
                'nombre' => 'ab',
                'precio' => '-5',
                'existencia' => '2.5',
                'categorias' => [],
            ])
            ->assertSessionHasErrors(['nombre', 'precio', 'existencia', 'categorias']);
    }
}