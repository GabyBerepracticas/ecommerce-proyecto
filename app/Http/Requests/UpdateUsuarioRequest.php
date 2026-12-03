<?php

namespace App\Http\Requests;

use App\Models\Usuario;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUsuarioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // la UsuarioPolicy se aplica en el controlador
    }

    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'min:2', 'max:100', 'regex:/^[\pL][\pL\s.\x27-]*$/u'],
            'apellidos' => ['required', 'string', 'min:2', 'max:100', 'regex:/^[\pL][\pL\s.\x27-]*$/u'],
            'usuario' => [
                'required', 'string', 'min:3', 'max:50', 'alpha_dash:ascii',
                Rule::unique('usuarios', 'usuario')->ignore($this->route('usuario')),
            ],
            'correo' => [
                'required', 'string', 'email:rfc', 'max:255',
                Rule::unique('usuarios', 'correo')->ignore($this->route('usuario')),
            ],
            // Si viene vacía, no se cambia la contraseña
            'clave' => ['nullable', 'string', 'min:8', 'max:100', 'regex:/^(?=.*[A-Za-z])(?=.*\d).+$/'],
            'rol' => ['sometimes', Rule::in(Usuario::ROLES)],
        ];
    }

    public function messages(): array
    {
        return [
            'nombre.required' => 'El nombre es obligatorio.',
            'nombre.regex' => 'El nombre solo puede contener letras, espacios, puntos, apóstrofos y guiones.',
            'apellidos.required' => 'Los apellidos son obligatorios.',
            'apellidos.regex' => 'Los apellidos solo pueden contener letras, espacios, puntos, apóstrofos y guiones.',
            'usuario.required' => 'El usuario es obligatorio.',
            'usuario.alpha_dash' => 'El usuario solo puede tener letras, números, guiones y guiones bajos.',
            'usuario.unique' => 'Ese nombre de usuario ya está en uso.',
            'correo.required' => 'El correo es obligatorio.',
            'correo.email' => 'Escribe un correo con formato válido.',
            'correo.unique' => 'Ya existe un usuario con ese correo.',
            'clave.min' => 'La nueva contraseña debe tener al menos :min caracteres.',
            'clave.regex' => 'La nueva contraseña debe incluir al menos una letra y un número.',
            'rol.in' => 'El rol seleccionado no es válido.',
        ];
    }
}