<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Models\Producto;
use App\Models\Usuario;
use App\Models\Venta;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $usuario = Auth::user();

        return view('dashboard', [
            'totalProductos' => Producto::count(),
            'totalCategorias' => Categoria::count(),
            'totalVentas' => Venta::visiblesPara($usuario)->count(),
            // Gate: solo quien puede gestionar usuarios ve este contador
            'totalUsuarios' => Gate::allows('gestionar-usuarios') ? Usuario::count() : null,
            // Dashboard general: solo el administrador
            'general' => Gate::allows('ver-dashboard-general') ? $this->estadisticasGenerales() : null,
        ]);
    }

    /**
     * Estadísticas del dashboard administrativo.
     * Todas se obtienen con relaciones Eloquent (has, withCount, with).
     */
    private function estadisticasGenerales(): array
    {
        // Solo cuentan las ventas VALIDADAS por un gerente
        $soloValidadas = fn ($q) => $q->where('estado', Venta::ESTADO_VALIDADA);

        return [
            // Usuario::count()
            'totalUsuarios' => Usuario::count(),

            // Usuarios con relación productos() (hasMany) -> scope vendedores()
            'totalVendedores' => Usuario::vendedores()->count(),

            // Usuarios con relación ventasComoCliente() (hasMany) -> scope compradores()
            'totalCompradores' => Usuario::compradores()->count(),

            // belongsToMany Categoria <-> Producto: withCount('productos')
            'productosPorCategoria' => Categoria::withCount('productos')
                ->orderByDesc('productos_count')
                ->orderBy('nombre')
                ->get(),

            // hasMany Producto -> ventas, contando solo las validadas
            'productoMasVendido' => Producto::withCount(['ventas' => $soloValidadas])
                ->with('usuario')
                ->orderByDesc('ventas_count')
                ->first(),

            // hasManyThrough Usuario -> Producto -> Venta (ventas de los productos del vendedor)
            'vendedorTop' => Usuario::vendedores()
                ->withCount(['ventasDeMisProductos as ventas_validadas' => fn ($q) => $q->where('ventas.estado', Venta::ESTADO_VALIDADA)])
                ->orderByDesc('ventas_validadas')
                ->first(),

            // belongsTo + hasMany + belongsToMany: Categoria -> productos -> ventas -> cliente
            'compradorFrecuentePorCategoria' => $this->compradorFrecuentePorCategoria($soloValidadas),
        ];
    }

    /**
     * Para cada categoría, el comprador con más compras validadas.
     * Recorre las relaciones Categoria -> productos -> ventas -> cliente.
     */
    private function compradorFrecuentePorCategoria(callable $soloValidadas): Collection
    {
        return Categoria::with(['productos.ventas' => fn ($q) => $soloValidadas($q)->with('cliente')])
            ->orderBy('nombre')
            ->get()
            ->map(function (Categoria $categoria) {
                $ventas = $categoria->productos->flatMap(fn ($producto) => $producto->ventas);

                $mejor = $ventas
                    ->groupBy('cliente_id')
                    ->map(fn ($grupo) => [
                        'cliente' => $grupo->first()->cliente,
                        'compras' => $grupo->count(),
                    ])
                    ->sortByDesc('compras')
                    ->first();

                return [
                    'categoria' => $categoria,
                    'cliente' => $mejor['cliente'] ?? null,
                    'compras' => $mejor['compras'] ?? 0,
                ];
            });
    }
}