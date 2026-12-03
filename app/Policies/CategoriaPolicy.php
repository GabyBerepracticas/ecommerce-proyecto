<?php

namespace App\Policies;

use App\Models\Categoria;
use App\Models\Usuario;

class CategoriaPolicy
{
    /** Cualquier visitante (incluso sin sesión) puede ver categorías. */
    public function viewAny(?Usuario $actor): bool
    {
        return true;
    }

    public function view(?Usuario $actor, Categoria $categoria): bool
    {
        return true;
    }

    /** CRUD completo de categorías: lo hace el cliente. */
    public function create(Usuario $actor): bool
    {
        return $actor->esCliente();
    }

    public function update(Usuario $actor, Categoria $categoria): bool
    {
        return $actor->esCliente();
    }

    public function delete(Usuario $actor, Categoria $categoria): bool
    {
        return $actor->esCliente();
    }
}