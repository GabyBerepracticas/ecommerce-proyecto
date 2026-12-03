@extends('layouts.app')

@section('titulo', 'Nueva compra')

@section('contenido')
    <h1 class="text-2xl font-semibold mb-4">Comprar producto</h1>

    <form method="POST" action="{{ route('ventas.store') }}" enctype="multipart/form-data" class="bg-white shadow rounded-lg p-6 max-w-xl">
        @csrf

        <div class="mb-4">
            <label for="producto_id" class="block text-sm font-medium text-gray-700">Producto</label>
            <select id="producto_id" name="producto_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" required>
                <option value="">Selecciona un producto…</option>
                @foreach ($productos as $producto)
                    <option value="{{ $producto->id }}" @selected((int) old('producto_id', $seleccionado) === $producto->id)>
                        {{ $producto->nombre }} — ${{ number_format($producto->precio, 2) }} — Vendedor: {{ $producto->usuario->nombre_completo }} ({{ $producto->existencia }} disp.)
                    </option>
                @endforeach
            </select>
            @error('producto_id')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div class="mb-4">
            <label for="ticket" class="block text-sm font-medium text-gray-700">Ticket (boucher) del pago</label>
            <input id="ticket" name="ticket" type="file" accept=".jpg,.jpeg,.png,.pdf" required class="mt-1 block w-full text-sm text-gray-700">
            <p class="mt-1 text-xs text-gray-500">Imagen (jpg, png) o PDF de hasta 4 MB. Solo tú y los gerentes podrán verlo.</p>
            @error('ticket')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <p class="text-sm text-gray-500 mb-4">Se compra 1 unidad y el total es el precio del producto. Un gerente validará tu pago.</p>

        <div class="flex gap-3">
            <button type="submit" class="px-4 py-2 bg-green-600 text-white text-sm rounded-md hover:bg-green-700">Confirmar compra</button>
            <a href="{{ route('productos.index') }}" class="px-4 py-2 text-sm text-gray-600 hover:underline">Cancelar</a>
        </div>
    </form>
@endsection