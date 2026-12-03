<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Producto;
use App\Models\Usuario;
use App\Models\Venta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AutorizacionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    private function usuario(string $nombre, string $apellido, string $rol): Usuario
    {
        return Usuario::factory()->conNombre($nombre, $apellido)->state(['rol' => $rol])->create();
    }

    private function producto(Usuario $vendedor, string $nombre = 'Mouse'): Producto
    {
        return Producto::create([
            'nombre' => $nombre, 'precio' => 100, 'existencia' => 5, 'usuario_id' => $vendedor->id,
        ]);
    }

    private function venta(Producto $producto, Usuario $comprador): Venta
    {
        return Venta::create([
            'producto_id' => $producto->id,
            'vendedor_id' => $producto->usuario_id,
            'cliente_id' => $comprador->id,
            'fecha' => now()->toDateString(),
            'total' => $producto->precio,
            'ticket' => 'ticket.png',
        ]);
    }

    public function test_invitado_puede_ver_productos_pero_no_ventas(): void
    {
        $this->get('/productos')->assertOk();
        $this->get('/ventas')->assertRedirect('/login');
        $this->get('/productos/create')->assertRedirect('/login');
    }

    public function test_cliente_puede_crear_productos_y_categorias(): void
    {
        $cliente = $this->usuario('Pedro', 'Martinez', 'cliente');

        $this->actingAs($cliente)->get('/productos/create')->assertOk();
        $this->actingAs($cliente)->get('/categorias/create')->assertOk();
    }

    public function test_gerente_y_administrador_no_crean_productos(): void
    {
        $gerente = $this->usuario('Mario', 'Sanchez', 'gerente');
        $admin = $this->usuario('Juan', 'Lopez', 'administrador');

        $this->actingAs($gerente)->get('/productos/create')->assertForbidden();
        $this->actingAs($admin)->get('/productos/create')->assertForbidden();
    }

    public function test_cliente_solo_edita_sus_productos(): void
    {
        $dueno = $this->usuario('Pedro', 'Martinez', 'cliente');
        $otro = $this->usuario('Maria', 'Martinez', 'cliente');
        $producto = $this->producto($dueno);

        $this->actingAs($dueno)->get("/productos/{$producto->id}/edit")->assertOk();
        $this->actingAs($otro)->get("/productos/{$producto->id}/edit")->assertForbidden();
    }

    public function test_gerente_edita_clientes_pero_no_gerentes(): void
    {
        $gerente = $this->usuario('Mario', 'Sanchez', 'gerente');
        $otroGerente = $this->usuario('Maria', 'Hernandez', 'gerente');
        $cliente = $this->usuario('Pedro', 'Martinez', 'cliente');

        $this->actingAs($gerente)->get("/usuarios/{$cliente->id}/edit")->assertOk();
        $this->actingAs($gerente)->get("/usuarios/{$otroGerente->id}/edit")->assertForbidden();
    }

    public function test_solo_administrador_crea_usuarios(): void
    {
        $gerente = $this->usuario('Mario', 'Sanchez', 'gerente');
        $admin = $this->usuario('Juan', 'Lopez', 'administrador');

        $this->actingAs($gerente)->get('/usuarios/create')->assertForbidden();
        $this->actingAs($admin)->get('/usuarios/create')->assertOk();
    }

    public function test_cliente_no_puede_comprar_su_propio_producto(): void
    {
        $vendedor = $this->usuario('Pedro', 'Martinez', 'cliente');
        $producto = $this->producto($vendedor);

        $this->actingAs($vendedor)
            ->post('/ventas', ['producto_id' => $producto->id])
            ->assertSessionHasErrors('producto_id');

        $this->assertSame(0, Venta::count());
    }

    public function test_cliente_solo_ve_sus_ventas_y_sus_tickets(): void
    {
        $vendedor = $this->usuario('Pedro', 'Martinez', 'cliente');
        $comprador = $this->usuario('Maria', 'Martinez', 'cliente');
        $ajeno = $this->usuario('Juan', 'Sanchez', 'cliente');
        $venta = $this->venta($this->producto($vendedor), $comprador);

        $this->actingAs($comprador)->get("/ventas/{$venta->id}")->assertOk();
        $this->actingAs($vendedor)->get("/ventas/{$venta->id}")->assertOk();
        $this->actingAs($ajeno)->get("/ventas/{$venta->id}")->assertForbidden();

        // El ticket solo lo ve quien pagó (o gerente/admin)
        $this->actingAs($vendedor)->get("/ventas/{$venta->id}/ticket")->assertForbidden();
        $this->actingAs($ajeno)->get("/ventas/{$venta->id}/ticket")->assertForbidden();
    }

    public function test_solo_el_gerente_valida_ventas(): void
    {
        $vendedor = $this->usuario('Pedro', 'Martinez', 'cliente');
        $comprador = $this->usuario('Maria', 'Martinez', 'cliente');
        $admin = $this->usuario('Juan', 'Lopez', 'administrador');
        $venta = $this->venta($this->producto($vendedor), $comprador);

        $this->actingAs($comprador)->post("/ventas/{$venta->id}/validar")->assertForbidden();
        $this->actingAs($admin)->post("/ventas/{$venta->id}/validar")->assertForbidden();
        $this->assertTrue($venta->fresh()->estaPendiente());
    }

    public function test_solo_administrador_ve_el_dashboard_general(): void
    {
        $admin = $this->usuario('Juan', 'Lopez', 'administrador');
        $cliente = $this->usuario('Pedro', 'Martinez', 'cliente');
        Categoria::create(['nombre' => 'Hogar']);

        $this->actingAs($admin)->get('/dashboard')->assertOk()->assertSee('Dashboard general');
        $this->actingAs($cliente)->get('/dashboard')->assertOk()->assertDontSee('Dashboard general');
    }
}