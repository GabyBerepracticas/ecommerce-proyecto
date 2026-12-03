<?php

namespace App\Services;

use App\Mail\CodigoVerificacionMail;
use App\Models\CodigoVerificacion;
use App\Models\Usuario;
use Illuminate\Support\Facades\Mail;

/**
 * Autenticación de dos factores (OTP por correo).
 *
 * - El código es numérico de 6 dígitos.
 * - Se guarda en BASE DE DATOS (modelo CodigoVerificacion) solo como hash HMAC.
 * - Expira a los 5 minutos, es de un solo uso y se invalida tras 5 intentos fallidos.
 */
class DobleFactor
{
    public const EXPIRA_MINUTOS = 5;

    public const MAX_INTENTOS = 5;

    public const OK = 'ok';
    public const INVALIDO = 'invalido';
    public const EXPIRADO = 'expirado';
    public const BLOQUEADO = 'bloqueado';

    /** Genera un código nuevo (invalida los anteriores) y lo envía por correo. */
    public function enviarCodigo(Usuario $usuario): void
    {
        $codigo = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        // Solo un código vigente por usuario
        $usuario->codigosVerificacion()->delete();

        $usuario->codigosVerificacion()->create([
            'codigo' => CodigoVerificacion::hashDe($codigo),
            'expira_en' => now()->addMinutes(self::EXPIRA_MINUTOS),
            'intentos' => 0,
        ]);

        Mail::to($usuario->correo)->send(new CodigoVerificacionMail($usuario, $codigo, self::EXPIRA_MINUTOS));
    }

    /** Compara el código capturado con el guardado. Devuelve una de las constantes. */
    public function verificar(Usuario $usuario, string $codigo): string
    {
        $registro = $usuario->codigosVerificacion()->latest('id')->first();

        if (! $registro || $registro->haExpirado()) {
            $usuario->codigosVerificacion()->delete();

            return self::EXPIRADO;
        }

        if ($registro->coincideCon($codigo)) {
            $registro->delete(); // el código es de un solo uso

            return self::OK;
        }

        $registro->increment('intentos');

        if ($registro->intentos >= self::MAX_INTENTOS) {
            $registro->delete();

            return self::BLOQUEADO;
        }

        return self::INVALIDO;
    }
}