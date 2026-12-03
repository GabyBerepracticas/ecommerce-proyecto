<?php

namespace Database\Seeders;

use App\Models\Categoria;
use App\Models\Producto;
use App\Models\ProductoImagen;
use App\Models\Usuario;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Cada uno de los 6 vendedores publica 3 productos (18 en total) y cada
 * producto tiene al menos una categoría y 2 imágenes de ejemplo en el disco público.
 */
class ProductoSeeder extends Seeder
{
    public function run(): void
    {
        // [nombre, descripción, precio, existencia, [categorías]] — 3 por vendedor
        $catalogo = [
            'cramirez' => [
                ['Laptop 14 pulgadas', 'Laptop ligera con 8 GB de RAM y SSD de 256 GB.', 11999.00, 12, ['Computación', 'Electrónica']],
                ['Mouse inalámbrico', 'Mouse ergonómico con receptor USB.', 249.50, 40, ['Computación', 'Oficina']],
                ['Teclado mecánico', 'Teclado mecánico retroiluminado.', 899.00, 15, ['Computación', 'Electrónica']],
            ],
            'lgomez' => [
                ['Audífonos Bluetooth', 'Audífonos con cancelación de ruido.', 1299.00, 25, ['Electrónica', 'Ofertas']],
                ['Bocina portátil', 'Bocina resistente al agua con 12 horas de batería.', 799.00, 20, ['Electrónica']],
                ['Cargador rápido 20 W', 'Cargador USB-C de carga rápida.', 199.00, 50, ['Electrónica', 'Ofertas']],
            ],
            'jdiaz' => [
                ['Licuadora 600 W', 'Licuadora con jarra de vidrio de 1.5 L.', 799.00, 12, ['Hogar']],
                ['Juego de sartenes', 'Set de 3 sartenes antiadherentes.', 649.00, 18, ['Hogar', 'Ofertas']],
                ['Lámpara de escritorio', 'Lámpara LED con brazo flexible.', 329.00, 22, ['Hogar', 'Oficina']],
            ],
            'atorres' => [
                ['Balón de fútbol', 'Balón oficial número 5.', 349.00, 30, ['Deportes', 'Ofertas']],
                ['Tapete de yoga', 'Tapete antiderrapante de 6 mm.', 289.00, 25, ['Deportes']],
                ['Botella térmica 1 L', 'Botella de acero inoxidable.', 219.00, 35, ['Deportes', 'Hogar']],
            ],
            'lmorales' => [
                ['Silla de oficina', 'Silla con soporte lumbar y ruedas.', 1899.00, 10, ['Oficina', 'Hogar']],
                ['Cuaderno profesional', 'Cuaderno de 100 hojas, pasta dura.', 59.90, 100, ['Oficina', 'Ofertas']],
                ['Organizador de escritorio', 'Organizador de madera con 5 compartimentos.', 189.00, 30, ['Oficina']],
            ],
            'svargas' => [
                ['Monitor 24 pulgadas', 'Monitor Full HD con entrada HDMI.', 2799.00, 10, ['Computación', 'Electrónica']],
                ['Mochila para laptop', 'Mochila acolchada para laptop de 15".', 459.00, 28, ['Computación', 'Deportes']],
                ['Webcam HD', 'Cámara web 1080p con micrófono.', 599.00, 16, ['Computación', 'Oficina']],
            ],
        ];

        foreach ($catalogo as $usuario => $productos) {
            $vendedor = Usuario::where('usuario', $usuario)->first();

            if (! $vendedor) {
                continue;
            }

            foreach ($productos as [$nombre, $descripcion, $precio, $existencia, $categorias]) {
                $producto = Producto::updateOrCreate(
                    ['nombre' => $nombre],
                    [
                        'descripcion' => $descripcion,
                        'precio' => $precio,
                        'existencia' => $existencia,
                        'usuario_id' => $vendedor->id,
                    ]
                );

                $producto->categorias()->sync(Categoria::whereIn('nombre', $categorias)->pluck('id'));

                if ($producto->imagenes()->doesntExist()) {
                    $this->crearImagenesDeEjemplo($producto);
                }
            }
        }
    }

    /** Genera 2 imágenes SVG de ejemplo en el disco PÚBLICO (storage/app/public/productos). */
    private function crearImagenesDeEjemplo(Producto $producto): void
    {
        $tono = crc32($producto->nombre) % 360;

        foreach ([1, 2] as $n) {
            $ruta = 'productos/ejemplo-'.Str::slug($producto->nombre).'-'.$n.'.svg';
            $nombre = htmlspecialchars($producto->nombre, ENT_XML1);
            $fondo = 'hsl('.(($tono + ($n - 1) * 40) % 360).', 55%, 45%)';

            $svg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="600" height="400" viewBox="0 0 600 400">
  <rect width="600" height="400" fill="{$fondo}"/>
  <text x="300" y="190" font-family="Arial, sans-serif" font-size="34" font-weight="bold" fill="#ffffff" text-anchor="middle">{$nombre}</text>
  <text x="300" y="235" font-family="Arial, sans-serif" font-size="20" fill="#ffffff" text-anchor="middle">Imagen {$n} (ejemplo)</text>
</svg>
SVG;

            Storage::disk(ProductoImagen::DISCO)->put($ruta, $svg);

            $producto->imagenes()->create(['ruta' => $ruta]);
        }
    }
}