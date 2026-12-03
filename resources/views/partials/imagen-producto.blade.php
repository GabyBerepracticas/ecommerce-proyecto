{{-- Miniatura del producto: primera imagen (disco público) o un recuadro vacío. Uso: @include('partials.imagen-producto', ['producto' => $p, 'alto' => 160]) --}}
@php($imagen = $producto->imagenes->first())
@if ($imagen)
    <img src="{{ $imagen->url }}" alt="{{ $producto->nombre }}"
         style="width:100%;height:{{ $alto ?? 160 }}px;object-fit:cover;border-radius:6px;">
@else
    <div style="width:100%;height:{{ $alto ?? 160 }}px;border-radius:6px;background:#e5e7eb;display:flex;align-items:center;justify-content:center;color:#9ca3af;font-size:13px;">Sin imagen</div>
@endif