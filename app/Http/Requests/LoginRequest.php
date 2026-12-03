<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // formulario público
    }

    public function rules(): array
    {
        return [
            // Acepta el nombre de usuario (ej. "admin") o el correo.
            'usuario' => ['required', 'string', 'min:3', 'max:255'],
            'clave' => ['required', 'string', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'usuario.required' => 'Escribe tu usuario o correo.',
            'usuario.min' => 'El usuario o correo debe tener al menos :min caracteres.',
            'clave.required' => 'Escribe tu contraseña.',
        ];
    }
}