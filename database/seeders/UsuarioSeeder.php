<?php

namespace Database\Seeders;

use App\Models\Usuario;
use Illuminate\Database\Seeder;

/**
 * 1 administrador + 2 gerentes + 6 vendedores + 10 compradores.
 *
 * Vendedor y comprador no son roles distintos: ambos son "cliente".
 * Un cliente es vendedor porque publica productos y comprador porque compra
 * (ver ProductoSeeder y VentaSeeder).
 *
 * Contraseñas: administrador -> "nimda"; el resto -> "123".
 * Correo del administrador: cámbialo con ADMIN_CORREO en el .env para
 * recibir el código 2FA en tu bandeja real.
 */
class UsuarioSeeder extends Seeder
{
    public const VENDEDORES = [
        ['Carlos', 'Ramirez', 'cramirez'],
        ['Laura', 'Gomez', 'lgomez'],
        ['Jorge', 'Diaz', 'jdiaz'],
        ['Ana', 'Torres', 'atorres'],
        ['Luis', 'Morales', 'lmorales'],
        ['Sofia', 'Vargas', 'svargas'],
    ];

    public const COMPRADORES = [
        ['Pedro', 'Martinez', 'pmartinez'],
        ['Pedro', 'Lopez', 'plopez'],
        ['Maria', 'Martinez', 'mmartinez'],
        ['Juan', 'Sanchez', 'jsanchez'],
        ['Elena', 'Cruz', 'ecruz'],
        ['Diego', 'Reyes', 'dreyes'],
        ['Paola', 'Mendoza', 'pmendoza'],
        ['Ricardo', 'Flores', 'rflores'],
        ['Daniela', 'Ortiz', 'dortiz'],
        ['Hector', 'Castillo', 'hcastillo'],
    ];

    public function run(): void
    {
        $dominio = '@tuxtla.tecnm.mx';

        // Administrador: usuario "admin" / contraseña "nimda"
        $this->crear('Administrador', 'General', 'admin', env('ADMIN_CORREO', 'admin'.$dominio), 'nimda', Usuario::ROL_ADMINISTRADOR);

        // 2 gerentes
        $this->crear('Mario', 'Sanchez', 'msanchez', 'msanchez'.$dominio, '123', Usuario::ROL_GERENTE);
        $this->crear('Maria', 'Hernandez', 'mhernandez', 'mhernandez'.$dominio, '123', Usuario::ROL_GERENTE);

        // 6 vendedores + 10 compradores (todos con rol cliente)
        foreach ([...self::VENDEDORES, ...self::COMPRADORES] as [$nombre, $apellido, $usuario]) {
            $this->crear($nombre, $apellido, $usuario, $usuario.$dominio, '123', Usuario::ROL_CLIENTE);
        }
    }

    private function crear(string $nombre, string $apellidos, string $usuario, string $correo, string $clave, string $rol): void
    {
        Usuario::updateOrCreate(
            ['usuario' => $usuario],
            compact('nombre', 'apellidos', 'correo', 'clave', 'rol')
        );
    }
}