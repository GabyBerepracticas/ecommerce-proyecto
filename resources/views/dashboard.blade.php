@extends('layouts.app')

@section('titulo', 'Inicio')

@section('contenido')
    <h1 class="text-2xl font-semibold">Hola, {{ auth()->user()->nombre }}</h1>
    <p class="text-gray-600 mt-1">Rol: <strong>{{ ucfirst(auth()->user()->rol) }}</strong></p>

    <div class="mt-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <a href="{{ route('productos.index') }}" class="bg-white rounded-lg shadow p-5 hover:shadow-md">
            <p class="text-sm text-gray-500">Productos</p>
            <p class="text-3xl font-bold text-indigo-600">{{ $totalProductos }}</p>
        </a>
        <a href="{{ route('categorias.index') }}" class="bg-white rounded-lg shadow p-5 hover:shadow-md">
            <p class="text-sm text-gray-500">Categorías</p>
            <p class="text-3xl font-bold text-indigo-600">{{ $totalCategorias }}</p>
        </a>
        <a href="{{ route('ventas.index') }}" class="bg-white rounded-lg shadow p-5 hover:shadow-md">
            <p class="text-sm text-gray-500">Ventas</p>
            <p class="text-3xl font-bold text-indigo-600">{{ $totalVentas }}</p>
        </a>
        @if (! is_null($totalUsuarios))
            <a href="{{ route('usuarios.index') }}" class="bg-white rounded-lg shadow p-5 hover:shadow-md">
                <p class="text-sm text-gray-500">Usuarios</p>
                <p class="text-3xl font-bold text-indigo-600">{{ $totalUsuarios }}</p>
            </a>
        @endif
    </div>

    {{-- ===== Dashboard general (solo administrador) ===== --}}
    @if ($general)
        <h2 class="text-xl font-semibold mt-10 mb-4">Dashboard general</h2>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="bg-white rounded-lg shadow p-5">
                <p class="text-sm text-gray-500">Total de usuarios</p>
                <p class="text-3xl font-bold text-indigo-600">{{ $general['totalUsuarios'] }}</p>
            </div>
            <div class="bg-white rounded-lg shadow p-5">
                <p class="text-sm text-gray-500">Total de vendedores</p>
                <p class="text-3xl font-bold text-indigo-600">{{ $general['totalVendedores'] }}</p>
                <p class="text-xs text-gray-400">Clientes con productos publicados</p>
            </div>
            <div class="bg-white rounded-lg shadow p-5">
                <p class="text-sm text-gray-500">Total de compradores</p>
                <p class="text-3xl font-bold text-indigo-600">{{ $general['totalCompradores'] }}</p>
                <p class="text-xs text-gray-400">Clientes con al menos una compra</p>
            </div>
        </div>

        <div class="mt-6 bg-white rounded-lg shadow p-6">
            <h3 class="font-semibold mb-3">Producto más vendido</h3>
            @if ($general['productoMasVendido'] && $general['productoMasVendido']->ventas_count > 0)
                <p class="text-sm">
                    <a href="{{ route('productos.show', $general['productoMasVendido']) }}" class="text-indigo-600 hover:underline font-medium">{{ $general['productoMasVendido']->nombre }}</a>
                    — {{ $general['productoMasVendido']->ventas_count }} ventas validadas
                    — Vendedor: {{ $general['productoMasVendido']->usuario->nombre_completo }}
                </p>
            @else
                <p class="text-sm text-gray-500">Aún no hay ventas validadas.</p>
            @endif
        </div>

        <div class="mt-6 bg-white rounded-lg shadow p-6">
            <h3 class="font-semibold mb-3">Vendedor con más ventas</h3>
            @if ($general['vendedorTop'] && $general['vendedorTop']->ventas_validadas > 0)
                <p class="text-sm">
                    {{ $general['vendedorTop']->nombre_completo }} — {{ $general['vendedorTop']->ventas_validadas }} ventas validadas
                </p>
            @else
                <p class="text-sm text-gray-500">Aún no hay ventas validadas.</p>
            @endif
        </div>

        <div class="mt-6 grid md:grid-cols-2 gap-6">
            <div class="bg-white rounded-lg shadow overflow-x-auto">
                <h3 class="font-semibold px-6 pt-6 pb-3">Productos por categoría</h3>
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-50 text-left text-gray-600">
                        <tr>
                            <th class="px-6 py-2">Categoría</th>
                            <th class="px-6 py-2">Productos</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @foreach ($general['productosPorCategoria'] as $categoria)
                            <tr>
                                <td class="px-6 py-2">{{ $categoria->nombre }}</td>
                                <td class="px-6 py-2">{{ $categoria->productos_count }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="bg-white rounded-lg shadow overflow-x-auto">
                <h3 class="font-semibold px-6 pt-6 pb-3">Comprador más frecuente por categoría</h3>
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-50 text-left text-gray-600">
                        <tr>
                            <th class="px-6 py-2">Categoría</th>
                            <th class="px-6 py-2">Comprador</th>
                            <th class="px-6 py-2">Compras</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @foreach ($general['compradorFrecuentePorCategoria'] as $fila)
                            <tr>
                                <td class="px-6 py-2">{{ $fila['categoria']->nombre }}</td>
                                <td class="px-6 py-2">{{ $fila['cliente']?->nombre_completo ?? '—' }}</td>
                                <td class="px-6 py-2">{{ $fila['compras'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        <p class="mt-3 text-xs text-gray-400">Las estadísticas de ventas cuentan únicamente ventas validadas por un gerente.</p>
    @endif
@endsection