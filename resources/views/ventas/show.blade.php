@extends('layouts.app')

@section('titulo', 'Venta #'.$venta->id)

@section('contenido')
    <div class="flex items-center justify-between mb-4">
        <h1 class="text-2xl font-semibold">Venta #{{ $venta->id }}</h1>
        <a href="{{ route('ventas.index') }}" class="text-sm text-indigo-600 hover:underline">← Volver</a>
    </div>

    <div class="bg-white shadow rounded-lg p-6 text-sm space-y-2 max-w-xl">
        <p><strong>Estado:</strong> @include('partials.estado-venta', ['venta' => $venta])</p>
        <p><strong>Fecha:</strong> {{ $venta->fecha->format('d/m/Y') }}</p>
        <p><strong>Producto:</strong> {{ $venta->producto->nombre }}</p>
        <p><strong>Comprador:</strong> {{ $venta->cliente->nombre_completo }} ({{ $venta->cliente->correo }})</p>
        <p><strong>Vendedor:</strong> {{ $venta->vendedor->nombre_completo }} ({{ $venta->vendedor->correo }})</p>
        <p><strong>Total:</strong> ${{ number_format($venta->total, 2) }}</p>

        @if ($venta->estaValidada())
            <p><strong>Validada por:</strong> {{ $venta->validador?->nombre_completo ?? '—' }}
                @if ($venta->validada_en) el {{ $venta->validada_en->format('d/m/Y H:i') }} @endif
            </p>
        @endif

        <div class="pt-3 flex gap-3">
            @can('verTicket', $venta)
                <a href="{{ route('ventas.ticket', $venta) }}" target="_blank" class="px-4 py-2 border border-indigo-600 text-indigo-600 rounded-md hover:bg-indigo-50">Ver ticket</a>
            @endcan

            @can('validar', $venta)
                @if ($venta->estaPendiente())
                    <form method="POST" action="{{ route('ventas.validar', $venta) }}" onsubmit="return confirm('¿Validar esta venta? Se enviarán correos al vendedor y al comprador.')">
                        @csrf
                        <button type="submit" class="px-4 py-2 bg-green-600 text-white rounded-md hover:bg-green-700">Validar venta</button>
                    </form>
                @endif
            @endcan
        </div>
    </div>
@endsection