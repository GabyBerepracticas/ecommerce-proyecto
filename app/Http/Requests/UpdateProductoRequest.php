<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProductoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // la ProductoPolicy se aplica en el controlador
    }

    public function rules(): array
    {
        return [
            'nombre' => [
                'required', 'string', 'min:3', 'max:255',
                Rule::unique('productos', 'nombre')->ignore($this->route('producto')),
            ],
            'descripcion' => ['nullable', 'string', 'min:10', 'max:1000'],
            'precio' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:99999999.99'],
            'existencia' => ['required', 'integer', 'min:0', 'max:100000'],
            'categorias' => ['required', 'array', 'min:1', 'max:5'],
            'categorias.*' => ['integer', 'distinct', 'exists:categorias,id'],
            // Imágenes (disco público): varias por producto
            'imagenes' => ['nullable', 'array', 'max:6'],
            'imagenes.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:min_width=200,min_height=200,max_width=6000,max_height=6000'],
            // Imágenes actuales que se quieren quitar
            'eliminar_imagenes' => ['nullable', 'array'],
            'eliminar_imagenes.*' => ['integer'],
        ];
    }

    public function messages(): array
    {
        return [
            'nombre.required' => 'El nombre del producto es obligatorio.',
            'nombre.min' => 'El nombre debe tener al menos :min caracteres.',
            'nombre.max' => 'El nombre no puede pasar de :max caracteres.',
            'nombre.unique' => 'Ya existe un producto con ese nombre.',
            'descripcion.min' => 'La descripción debe tener al menos :min caracteres (o déjala vacía).',
            'descripcion.max' => 'La descripción no puede pasar de :max caracteres.',
            'precio.required' => 'El precio es obligatorio.',
            'precio.numeric' => 'El precio debe ser un número.',
            'precio.decimal' => 'El precio admite como máximo 2 decimales.',
            'precio.gt' => 'El precio debe ser mayor que cero.',
            'precio.max' => 'El precio es demasiado grande.',
            'existencia.required' => 'La existencia es obligatoria.',
            'existencia.integer' => 'La existencia debe ser un número entero.',
            'existencia.min' => 'La existencia no puede ser negativa.',
            'existencia.max' => 'La existencia no puede pasar de :max piezas.',
            'categorias.required' => 'Selecciona al menos una categoría.',
            'categorias.min' => 'Selecciona al menos una categoría.',
            'categorias.max' => 'Un producto puede tener como máximo :max categorías.',
            'categorias.*.exists' => 'Una de las categorías seleccionadas no existe.',
            'categorias.*.distinct' => 'Hay categorías repetidas.',
            'imagenes.max' => 'Puedes subir como máximo :max imágenes a la vez.',
            'imagenes.*.image' => 'Cada archivo debe ser una imagen.',
            'imagenes.*.mimes' => 'Las imágenes deben ser jpg, png o webp.',
            'imagenes.*.max' => 'Cada imagen debe pesar máximo 2 MB.',
            'imagenes.*.dimensions' => 'Cada imagen debe medir al menos 200x200 px y como máximo 6000x6000 px.',
        ];
    }
}