<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * Imagen de un producto. El archivo vive en el disco PÚBLICO ("public"),
 * por eso se puede mostrar directamente con una URL (/storage/...).
 */
#[Fillable(['producto_id', 'ruta'])]
class ProductoImagen extends Model
{
    public const DISCO = 'public';

    protected $table = 'producto_imagenes';

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class, 'producto_id');
    }

    /** URL pública de la imagen. */
    protected function url(): Attribute
    {
        return Attribute::get(fn () => Storage::disk(self::DISCO)->url($this->ruta));
    }
}