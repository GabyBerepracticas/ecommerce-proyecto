<!DOCTYPE html>
<html lang="es">
<body style="font-family: Arial, sans-serif; color: #111827; background: #f3f4f6; padding: 24px;">
    <div style="max-width: 560px; margin: 0 auto; background: #ffffff; border-radius: 8px; padding: 24px;">
        <h2 style="margin-top: 0; color: #4f46e5;">¡Tu compra fue validada!</h2>
        <p>Hola {{ $venta->cliente->nombre }}, validamos tu pago de la compra <strong>#{{ $venta->id }}</strong>.</p>

        <ul>
            <li><strong>Producto:</strong> {{ $venta->producto->nombre }}</li>
            <li><strong>Total pagado:</strong> ${{ number_format($venta->total, 2) }}</li>
        </ul>

        <h3>Datos del vendedor</h3>
        <ul>
            <li><strong>Nombre:</strong> {{ $venta->vendedor->nombre_completo }}</li>
            <li><strong>Correo:</strong> {{ $venta->vendedor->correo }}</li>
        </ul>

        <p><strong>¿Qué sigue?</strong> Envía un correo al vendedor a
            <a href="mailto:{{ $venta->vendedor->correo }}">{{ $venta->vendedor->correo }}</a>
            para coordinar la entrega de tu producto. Menciona el número de compra #{{ $venta->id }}.</p>
    </div>
</body>
</html>