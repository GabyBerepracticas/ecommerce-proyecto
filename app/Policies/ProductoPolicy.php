<?php

namespace App\Policies;

use App\Models\Producto;
use App\Models\Usuario;

class ProductoPolicy
{
    /** Cualquier visitante (incluso sin sesión) puede ver productos. */
    public function viewAny(?Usuario $actor): bool
    {
        return true;
    }

    public function view(?Usuario $actor, Producto $producto): bool
    {
        return true;
    }

    /** CRUD de productos: lo hace el cliente (cada cliente es vendedor de sus productos). */
    public function create(Usuario $actor): bool
    {
        return $actor->esCliente();
    }

    /** El cliente solo edita los productos que él publicó. */
    public function update(Usuario $actor, Producto $producto): bool
    {
        return $actor->esCliente() && $producto->usuario_id === $actor->id;
    }

    public function delete(Usuario $actor, Producto $producto): bool
    {
        return $this->update($actor, $producto);
    }
}