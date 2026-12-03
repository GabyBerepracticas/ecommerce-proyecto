<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['producto_id', 'vendedor_id', 'cliente_id', 'fecha', 'total', 'ticket', 'estado', 'validada_por', 'validada_en'])]
class Venta extends Model
{
    public const ESTADO_PENDIENTE = 'pendiente';
    public const ESTADO_VALIDADA = 'validada';

    /** Disco PRIVADO donde se guardan los tickets (boucher) de pago. */
    public const DISCO_TICKETS = 'tickets';

    protected $table = 'ventas';

    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'total' => 'decimal:2',
            'validada_en' => 'datetime',
        ];
    }

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class);
    }

    /** El comprador. */
    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'cliente_id');
    }

    public function vendedor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'vendedor_id');
    }

    /** El gerente que validó la venta. */
    public function validador(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'validada_por');
    }

    public function estaPendiente(): bool
    {
        return $this->estado === self::ESTADO_PENDIENTE;
    }

    public function estaValidada(): bool
    {
        return $this->estado === self::ESTADO_VALIDADA;
    }

    public function scopeValidadas(Builder $query): Builder
    {
        return $query->where('estado', self::ESTADO_VALIDADA);
    }

    /**
     * Limita el listado según el rol:
     *  - administrador y gerente: todas las ventas (el gerente las valida).
     *  - cliente: solo sus ventas (las que compró y las que vendió).
     */
    public function scopeVisiblesPara(Builder $query, Usuario $usuario): Builder
    {
        if ($usuario->esAdministrador() || $usuario->esGerente()) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($usuario) {
            $q->where('cliente_id', $usuario->id)
                ->orWhere('vendedor_id', $usuario->id);
        });
    }
}