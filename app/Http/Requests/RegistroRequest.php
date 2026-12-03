<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RegistroRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // registro público
    }

    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'min:2', 'max:100', 'regex:/^[\pL][\pL\s.\x27-]*$/u'],
            'apellidos' => ['required', 'string', 'min:2', 'max:100', 'regex:/^[\pL][\pL\s.\x27-]*$/u'],
            'usuario' => ['required', 'string', 'min:3', 'max:50', 'alpha_dash:ascii', 'unique:usuarios,usuario'],
            'correo' => ['required', 'string', 'email:rfc', 'max:255', 'unique:usuarios,correo'],
            // Mínimo 8 caracteres con al menos una letra y un número
            'clave' => ['required', 'string', 'min:8', 'max:100', 'regex:/^(?=.*[A-Za-z])(?=.*\d).+$/', 'confirmed'],
        ];
    }

    public function messages(): array
    {
        return [
            'nombre.required' => 'Escribe tu nombre.',
            'nombre.min' => 'El nombre debe tener al menos :min caracteres.',
            'nombre.regex' => 'El nombre solo puede contener letras, espacios, puntos, apóstrofos y guiones.',
            'apellidos.required' => 'Escribe tus apellidos.',
            'apellidos.min' => 'Los apellidos deben tener al menos :min caracteres.',
            'apellidos.regex' => 'Los apellidos solo pueden contener letras, espacios, puntos, apóstrofos y guiones.',
            'usuario.required' => 'Elige un nombre de usuario.',
            'usuario.min' => 'El usuario debe tener al menos :min caracteres.',
            'usuario.alpha_dash' => 'El usuario solo puede tener letras, números, guiones y guiones bajos (sin espacios ni acentos).',
            'usuario.unique' => 'Ese nombre de usuario ya está en uso.',
            'correo.required' => 'Escribe tu correo electrónico.',
            'correo.email' => 'Escribe un correo con formato válido, por ejemplo nombre@dominio.com.',
            'correo.unique' => 'Ya existe una cuenta con ese correo.',
            'clave.required' => 'Escribe una contraseña.',
            'clave.min' => 'La contraseña debe tener al menos :min caracteres.',
            'clave.regex' => 'La contraseña debe incluir al menos una letra y un número.',
            'clave.confirmed' => 'La confirmación de la contraseña no coincide.',
        ];
    }
}