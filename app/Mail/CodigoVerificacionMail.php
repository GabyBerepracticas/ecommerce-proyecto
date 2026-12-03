<?php

namespace App\Mail;

use App\Models\Usuario;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Correo con el código OTP de la autenticación de dos factores. */
class CodigoVerificacionMail extends Mailable
{
    public function __construct(
        public Usuario $usuario,
        public string $codigo,
        public int $minutos,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Tu código de verificación');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.codigo-verificacion');
    }
}