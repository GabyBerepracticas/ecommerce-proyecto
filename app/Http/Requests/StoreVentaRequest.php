<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreVentaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // la VentaPolicy se aplica en el controlador
    }

    public function rules(): array
    {
        return [
            // El producto debe existir, tener existencia y NO ser del propio comprador
            'producto_id' => [
                'required', 'integer',
                Rule::exists('productos', 'id')
                    ->where('existencia', '>', 0)
                    ->where('usuario_id', '!=', $this->user()->id),
            ],
            // Ticket (boucher) del pago: se guarda en el disco PRIVADO
            'ticket' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
        ];
    }

    public function messages(): array
    {
        return [
            'producto_id.exists' => 'El producto no existe, ya no tiene existencia o es tuyo (no puedes comprar tus propios productos).',
            'ticket.required' => 'Adjunta el ticket (boucher) de tu pago.',
            'ticket.mimes' => 'El ticket debe ser una imagen (jpg, png) o un PDF.',
            'ticket.max' => 'El ticket no debe pesar más de 4 MB.',
        ];
    }
}