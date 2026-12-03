<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class VerificarCodigoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'codigo' => ['required', 'string', 'digits:6'],
        ];
    }

    public function messages(): array
    {
        return [
            'codigo.required' => 'Escribe el código que te enviamos por correo.',
            'codigo.digits' => 'El código debe tener exactamente 6 dígitos numéricos.',
        ];
    }
}