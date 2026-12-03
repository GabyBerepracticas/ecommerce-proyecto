<!DOCTYPE html>
<html lang="es">
<body style="font-family: Arial, sans-serif; color: #111827; background: #f3f4f6; padding: 24px;">
    <div style="max-width: 560px; margin: 0 auto; background: #ffffff; border-radius: 8px; padding: 24px;">
        <h2 style="margin-top: 0; color: #4f46e5;">¡Tu venta fue validada!</h2>
        <p>Hola {{ $venta->vendedor->nombre }}, un gerente validó el pago de la venta <strong>#{{ $venta->id }}</strong>.</p>

        <h3>Producto vendido</h3>
        <ul>
            <li><strong>Producto:</strong> {{ $venta->producto->nombre }}</li>
            <li><strong>Cantidad:</strong> 1</li>
            <li><strong>Total:</strong> ${{ number_format($venta->total, 2) }}</li>
            <li><strong>Fecha:</strong> {{ $venta->fecha->format('d/m/Y') }}</li>
        </ul>

        <h3>Datos del comprador</h3>
        <ul>
            <li><strong>Nombre:</strong> {{ $venta->cliente->nombre_completo }}</li>
            <li><strong>Correo:</strong> {{ $venta->cliente->correo }}</li>
        </ul>

        <p>Ponte en contacto con el comprador para coordinar la entrega del producto.</p>
    </div>
</body>
</html>