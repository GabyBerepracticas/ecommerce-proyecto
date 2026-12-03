<?php

namespace App\Http\Requests;

use App\Models\Usuario;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreUsuarioRequest extends FormRequest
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
            'usuario' => ['required', 'string', 'min:3', 'max:50', 'alpha_dash:ascii', 'unique:usuarios,usuario'],
            'correo' => ['required', 'string', 'email:rfc', 'max:255', 'unique:usuarios,correo'],
            'clave' => ['required', 'string', 'min:8', 'max:100', 'regex:/^(?=.*[A-Za-z])(?=.*\d).+$/'],
            'rol' => ['required', Rule::in(Usuario::ROLES)],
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
            'clave.required' => 'La contraseña es obligatoria.',
            'clave.min' => 'La contraseña debe tener al menos :min caracteres.',
            'clave.regex' => 'La contraseña debe incluir al menos una letra y un número.',
            'rol.required' => 'Selecciona un rol.',
            'rol.in' => 'El rol seleccionado no es válido.',
        ];
    }
}