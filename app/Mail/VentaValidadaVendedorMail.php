<?php

namespace App\Mail;

use App\Models\Venta;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Venta validada -> VENDEDOR: producto vendido y datos del comprador. */
class VentaValidadaVendedorMail extends Mailable
{
    public function __construct(public Venta $venta)
    {
        $this->venta->loadMissing(['producto', 'cliente', 'vendedor']);
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Vendiste "'.$this->venta->producto->nombre.'" (venta #'.$this->venta->id.')');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.venta-validada-vendedor');
    }
}