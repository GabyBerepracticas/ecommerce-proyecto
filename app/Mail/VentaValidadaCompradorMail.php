<?php

namespace App\Mail;

use App\Models\Venta;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Venta validada -> COMPRADOR: correo del vendedor e instrucción de contacto. */
class VentaValidadaCompradorMail extends Mailable
{
    public function __construct(public Venta $venta)
    {
        $this->venta->loadMissing(['producto', 'cliente', 'vendedor']);
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Tu compra #'.$this->venta->id.' fue validada');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.venta-validada-comprador');
    }
}