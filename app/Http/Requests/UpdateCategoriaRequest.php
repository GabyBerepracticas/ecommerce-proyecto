<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCategoriaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // la CategoriaPolicy se aplica en el controlador
    }

    public function rules(): array
    {
        return [
            'nombre' => [
                'required', 'string', 'min:3', 'max:100', 'regex:/^[\pL\d][\pL\d\s&,.\x27-]*$/u',
                Rule::unique('categorias', 'nombre')->ignore($this->route('categoria')),
            ],
            'descripcion' => ['nullable', 'string', 'min:10', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'nombre.required' => 'El nombre de la categoría es obligatorio.',
            'nombre.min' => 'El nombre debe tener al menos :min caracteres.',
            'nombre.max' => 'El nombre no puede pasar de :max caracteres.',
            'nombre.regex' => 'El nombre solo puede contener letras, números, espacios y los signos & , . \' -',
            'nombre.unique' => 'Ya existe una categoría con ese nombre.',
            'descripcion.min' => 'La descripción debe tener al menos :min caracteres (o déjala vacía).',
            'descripcion.max' => 'La descripción no puede pasar de :max caracteres.',
        ];
    }
}