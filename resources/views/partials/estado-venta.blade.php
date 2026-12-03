{{-- Etiqueta de estado de la venta. Uso: @include('partials.estado-venta', ['venta' => $venta]) --}}
@if ($venta->estaValidada())
    <span class="inline-block px-2 py-0.5 rounded-full bg-green-100 text-green-800 text-xs">Validada</span>
@else
    <span class="inline-block px-2 py-0.5 rounded-full text-xs" style="background:#fef3c7;color:#92400e;">Pendiente</span>
@endif