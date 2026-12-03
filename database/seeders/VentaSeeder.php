<?php

namespace Database\Seeders;

use App\Models\Producto;
use App\Models\Usuario;
use App\Models\Venta;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * Compras de ejemplo: cada uno de los 10 compradores compra al menos una vez.
 * La mayoría están validadas por un gerente y las últimas quedan pendientes.
 * Cada venta lleva su ticket (boucher) en el disco PRIVADO.
 */
class VentaSeeder extends Seeder
{
    public function run(): void
    {
        if (Venta::exists()) {
            return;
        }

        $compradores = Usuario::whereIn('usuario', array_column(UsuarioSeeder::COMPRADORES, 2))->orderBy('id')->get();
        $productos = Producto::orderBy('id')->get();
        $gerente = Usuario::where('rol', Usuario::ROL_GERENTE)->orderBy('id')->first();

        if ($compradores->count() < 10 || $productos->isEmpty() || ! $gerente) {
            return;
        }

        // [índice de producto, índice de comprador]
        $compras = [
            [0, 0], [0, 1], [0, 0], [1, 2], [1, 3], [2, 4], [3, 5], [4, 6],
            [5, 7], [6, 8], [7, 9], [8, 0], [9, 1], [10, 2], [11, 3], [12, 4],
            [13, 5], [14, 6], [15, 7], [16, 8], [17, 9], [0, 0], [3, 5], [6, 8],
            [9, 1], [12, 4],
        ];

        $total = count($compras);
        $pendientes = 4; // las últimas 4 quedan por validar

        foreach ($compras as $i => [$indiceProducto, $indiceComprador]) {
            $producto = $productos[$indiceProducto % $productos->count()];
            $comprador = $compradores[$indiceComprador];
            $fecha = now()->subDays($total - $i)->toDateString();
            $validada = $i < $total - $pendientes;

            $venta = Venta::create([
                'producto_id' => $producto->id,
                'vendedor_id' => $producto->usuario_id,
                'cliente_id' => $comprador->id,
                'fecha' => $fecha,
                'total' => $producto->precio,
                'estado' => $validada ? Venta::ESTADO_VALIDADA : Venta::ESTADO_PENDIENTE,
                'validada_por' => $validada ? $gerente->id : null,
                'validada_en' => $validada ? $fecha.' 12:00:00' : null,
            ]);

            $producto->decrement('existencia');

            $venta->update(['ticket' => $this->crearTicket($venta, $producto, $comprador)]);
        }
    }

    /** Crea un ticket de ejemplo en el disco privado y devuelve su ruta. */
    private function crearTicket(Venta $venta, Producto $producto, Usuario $comprador): string
    {
        $ruta = 'ejemplo-ticket-'.$venta->id.'.svg';
        $producto_nombre = htmlspecialchars($producto->nombre, ENT_XML1);
        $comprador_nombre = htmlspecialchars($comprador->nombre_completo, ENT_XML1);
        $importe = number_format((float) $venta->total, 2);

        $svg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="400" height="260" viewBox="0 0 400 260">
  <rect width="400" height="260" fill="#ffffff" stroke="#9ca3af"/>
  <text x="200" y="40" font-family="Arial, sans-serif" font-size="22" font-weight="bold" text-anchor="middle">TICKET DE PAGO #{$venta->id}</text>
  <text x="24" y="95" font-family="Arial, sans-serif" font-size="16">Comprador: {$comprador_nombre}</text>
  <text x="24" y="130" font-family="Arial, sans-serif" font-size="16">Producto: {$producto_nombre}</text>
  <text x="24" y="165" font-family="Arial, sans-serif" font-size="16">Total pagado: \${$importe}</text>
  <text x="200" y="230" font-family="Arial, sans-serif" font-size="13" fill="#6b7280" text-anchor="middle">Ticket de ejemplo (seeder)</text>
</svg>
SVG;

        Storage::disk(Venta::DISCO_TICKETS)->put($ruta, $svg);

        return $ruta;
    }
}