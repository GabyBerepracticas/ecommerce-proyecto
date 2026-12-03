<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProductoRequest;
use App\Http\Requests\UpdateProductoRequest;
use App\Models\Categoria;
use App\Models\Producto;
use App\Models\ProductoImagen;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProductoController extends Controller
{
    private const MAX_IMAGENES = 6;

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Producto::class);

        $usuario = $request->user();
        $soloMios = $usuario && $request->boolean('mios');

        return view('productos.index', [
            'soloMios' => $soloMios,
            'productos' => Producto::with(['usuario', 'categorias', 'imagenes'])
                ->when($soloMios, fn ($q) => $q->where('usuario_id', $usuario->id))
                ->orderBy('id')
                ->paginate(10)
                ->withQueryString(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Producto::class);

        return view('productos.create', [
            'categorias' => Categoria::orderBy('nombre')->get(),
        ]);
    }

    public function store(StoreProductoRequest $request): RedirectResponse
    {
        $this->authorize('create', Producto::class);

        $producto = Producto::create([
            ...$request->safe()->only(['nombre', 'descripcion', 'precio', 'existencia']),
            'usuario_id' => $request->user()->id, // el vendedor es quien lo crea
        ]);

        $producto->categorias()->sync($request->validated('categorias'));
        $this->guardarImagenes($producto, (array) $request->file('imagenes', []));

        Log::channel('productos')->info('Producto creado', [
            'usuario_id' => $request->user()->id,
            'producto_id' => $producto->id,
            'nombre' => $producto->nombre,
            'ip' => $request->ip(),
        ]);

        return redirect()->route('productos.index')->with('exito', 'Producto creado correctamente.');
    }

    public function show(Producto $producto): View
    {
        $this->authorize('view', $producto);

        return view('productos.show', [
            'producto' => $producto->load(['usuario', 'categorias', 'imagenes']),
        ]);
    }

    public function edit(Producto $producto): View
    {
        $this->authorize('update', $producto);

        return view('productos.edit', [
            'producto' => $producto->load(['categorias', 'imagenes']),
            'categorias' => Categoria::orderBy('nombre')->get(),
        ]);
    }

    public function update(UpdateProductoRequest $request, Producto $producto): RedirectResponse
    {
        $this->authorize('update', $producto);

        // Imágenes actuales que el usuario marcó para quitar (solo las de ESTE producto)
        $aQuitar = $producto->imagenes()
            ->whereIn('id', $request->validated('eliminar_imagenes') ?? [])
            ->get();

        $nuevas = (array) $request->file('imagenes', []);

        if ($producto->imagenes()->count() - $aQuitar->count() + count($nuevas) > self::MAX_IMAGENES) {
            throw ValidationException::withMessages([
                'imagenes' => 'Un producto puede tener máximo '.self::MAX_IMAGENES.' imágenes.',
            ]);
        }

        $producto->update($request->safe()->only(['nombre', 'descripcion', 'precio', 'existencia']));
        $producto->categorias()->sync($request->validated('categorias'));

        foreach ($aQuitar as $imagen) {
            Storage::disk(ProductoImagen::DISCO)->delete($imagen->ruta);
            $imagen->delete();
        }

        $this->guardarImagenes($producto, $nuevas);

        Log::channel('productos')->info('Producto editado', [
            'usuario_id' => $request->user()->id,
            'producto_id' => $producto->id,
            'nombre' => $producto->nombre,
            'ip' => $request->ip(),
        ]);

        return redirect()->route('productos.index')->with('exito', 'Producto actualizado correctamente.');
    }

    public function destroy(Producto $producto): RedirectResponse
    {
        $this->authorize('delete', $producto);

        $datos = [
            'usuario_id' => request()->user()->id,
            'producto_id' => $producto->id,
            'nombre' => $producto->nombre,
            'ip' => request()->ip(),
        ];

        $rutas = $producto->imagenes()->pluck('ruta')->all();

        try {
            $producto->delete(); // las filas de producto_imagenes se borran en cascada
        } catch (QueryException) {
            return back()->with('error', 'No se puede eliminar: el producto ya tiene ventas registradas.');
        }

        // Ya se borró el producto: ahora sí se eliminan los archivos del disco público
        Storage::disk(ProductoImagen::DISCO)->delete($rutas);

        Log::channel('productos')->info('Producto eliminado', $datos);

        return redirect()->route('productos.index')->with('exito', 'Producto eliminado correctamente.');
    }

    /**
     * Guarda las imágenes subidas en el disco PÚBLICO (storage/app/public/productos)
     * y registra cada una en la tabla producto_imagenes.
     *
     * @param  array<int, \Illuminate\Http\UploadedFile>  $archivos
     */
    private function guardarImagenes(Producto $producto, array $archivos): void
    {
        foreach ($archivos as $archivo) {
            $ruta = $archivo->store('productos', ProductoImagen::DISCO);

            $producto->imagenes()->create(['ruta' => $ruta]);
        }
    }
}