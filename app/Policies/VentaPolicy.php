<?php

namespace App\Policies;

use App\Models\Usuario;
use App\Models\Venta;

class VentaPolicy
{
    /** El listado se filtra por rol con Venta::visiblesPara(). */
    public function viewAny(Usuario $actor): bool
    {
        return true;
    }

    /**
     * Administrador y gerente ven cualquier venta.
     * El cliente solo ve las suyas (como comprador o como vendedor).
     */
    public function view(Usuario $actor, Venta $venta): bool
    {
        return $actor->esAdministrador()
            || $actor->esGerente()
            || $venta->cliente_id === $actor->id
            || $venta->vendedor_id === $actor->id;
    }

    /** Comprar es acción del cliente (la regla "no comprar lo propio" está en StoreVentaRequest). */
    public function create(Usuario $actor): bool
    {
        return $actor->esCliente();
    }

    /** Validar ventas: solo el gerente. */
    public function validar(Usuario $actor, Venta $venta): bool
    {
        return $actor->esGerente();
    }

    /**
     * Ver/descargar el ticket (boucher):
     *  - gerente y administrador: todos los tickets.
     *  - cliente: solo sus tickets (los de sus compras).
     */
    public function verTicket(Usuario $actor, Venta $venta): bool
    {
        return $actor->esAdministrador()
            || $actor->esGerente()
            || $venta->cliente_id === $actor->id;
    }

    /** Anular una venta (devuelve la existencia al producto): solo el administrador. */
    public function delete(Usuario $actor, Venta $venta): bool
    {
        return $actor->esAdministrador();
    }
}