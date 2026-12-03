<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Código OTP (de un solo uso) de la autenticación de dos factores.
 * Solo se guarda el hash del código; el código real únicamente viaja por correo.
 */
#[Fillable(['usuario_id', 'codigo', 'expira_en', 'intentos'])]
class CodigoVerificacion extends Model
{
    protected $table = 'codigos_verificacion';

    protected function casts(): array
    {
        return [
            'expira_en' => 'datetime',
            'intentos' => 'integer',
        ];
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }

    public function haExpirado(): bool
    {
        return $this->expira_en->isPast();
    }

    /** Hash HMAC del código con la APP_KEY. */
    public static function hashDe(string $codigo): string
    {
        return hash_hmac('sha256', $codigo, (string) config('app.key'));
    }

    public function coincideCon(string $codigo): bool
    {
        return hash_equals($this->codigo, self::hashDe($codigo));
    }
}