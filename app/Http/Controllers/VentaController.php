<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreVentaRequest;
use App\Mail\VentaValidadaCompradorMail;
use App\Mail\VentaValidadaVendedorMail;
use App\Models\Producto;
use App\Models\Venta;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class VentaController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Venta::class);

        return view('ventas.index', [
            'ventas' => Venta::visiblesPara($request->user())
                ->with(['producto', 'cliente', 'vendedor'])
                ->orderByDesc('fecha')
                ->orderByDesc('id')
                ->paginate(10),
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Venta::class);

        return view('ventas.create', [
            // Solo productos con existencia y que NO sean del comprador
            'productos' => Producto::with('usuario')
                ->where('existencia', '>', 0)
                ->where('usuario_id', '!=', $request->user()->id)
                ->orderBy('nombre')
                ->get(),
            'seleccionado' => $request->integer('producto'),
        ]);
    }

    public function store(StoreVentaRequest $request): RedirectResponse
    {
        $this->authorize('create', Venta::class);

        // Ticket (boucher) -> disco PRIVADO "tickets" (sin URL pública)
        $rutaTicket = $request->file('ticket')->store('', Venta::DISCO_TICKETS);

        try {
            $venta = DB::transaction(function () use ($request, $rutaTicket) {
                $producto = Producto::lockForUpdate()->findOrFail($request->validated('producto_id'));

                if ($producto->existencia < 1) {
                    throw ValidationException::withMessages([
                        'producto_id' => 'El producto ya no tiene existencia.',
                    ]);
                }

                $producto->decrement('existencia');

                return Venta::create([
                    'producto_id' => $producto->id,
                    'vendedor_id' => $producto->usuario_id,   // el vendedor es el dueño del producto
                    'cliente_id' => $request->user()->id,     // el comprador es quien está logueado
                    'fecha' => now()->toDateString(),
                    'total' => $producto->precio,
                    'ticket' => $rutaTicket,
                    'estado' => Venta::ESTADO_PENDIENTE,      // un gerente debe validarla
                ]);
            });
        } catch (Throwable $e) {
            Storage::disk(Venta::DISCO_TICKETS)->delete($rutaTicket); // no dejar archivos huérfanos

            throw $e;
        }

        Log::channel('ventas')->info('Venta creada', [
            'venta_id' => $venta->id,
            'producto_id' => $venta->producto_id,
            'cliente_id' => $venta->cliente_id,
            'vendedor_id' => $venta->vendedor_id,
            'total' => $venta->total,
            'ip' => $request->ip(),
        ]);

        return redirect()->route('ventas.show', $venta)
            ->with('exito', 'Compra registrada. Un gerente validará tu pago.');
    }

    public function show(Venta $venta): View
    {
        $this->authorize('view', $venta);

        return view('ventas.show', [
            'venta' => $venta->load(['producto', 'cliente', 'vendedor', 'validador']),
        ]);
    }

    /** Descarga/visualiza el ticket desde el disco privado (solo quien lo autoriza la policy). */
    public function ticket(Venta $venta): StreamedResponse
    {
        $this->authorize('verTicket', $venta);

        $disco = Storage::disk(Venta::DISCO_TICKETS);

        abort_if(blank($venta->ticket) || ! $disco->exists($venta->ticket), 404, 'El ticket no existe.');

        return $disco->response($venta->ticket);
    }

    /** El gerente valida la venta y se notifica por correo al vendedor y al comprador. */
    public function validar(Request $request, Venta $venta): RedirectResponse
    {
        $this->authorize('validar', $venta);

        if (! $venta->estaPendiente()) {
            return back()->with('error', 'Esta venta ya fue validada.');
        }

        $venta->update([
            'estado' => Venta::ESTADO_VALIDADA,
            'validada_por' => $request->user()->id,
            'validada_en' => now(),
        ]);

        Log::channel('ventas')->info('Venta validada', [
            'venta_id' => $venta->id,
            'gerente_id' => $request->user()->id,
            'ip' => $request->ip(),
        ]);

        $venta->load(['producto', 'cliente', 'vendedor']);

        try {
            // 1) Vendedor: producto vendido + datos del comprador
            Mail::to($venta->vendedor->correo)->send(new VentaValidadaVendedorMail($venta));
            // 2) Comprador: correo del vendedor + instrucción de contacto
            Mail::to($venta->cliente->correo)->send(new VentaValidadaCompradorMail($venta));
        } catch (Throwable $e) {
            Log::channel('ventas')->error('No se pudieron enviar los correos de la venta', [
                'venta_id' => $venta->id,
                'error' => $e->getMessage(),
            ]);

            return redirect()->route('ventas.show', $venta)
                ->with('error', 'La venta quedó validada, pero no se pudieron enviar los correos de notificación.');
        }

        return redirect()->route('ventas.show', $venta)
            ->with('exito', 'Venta validada. Se notificó por correo al vendedor y al comprador.');
    }

    public function destroy(Request $request, Venta $venta): RedirectResponse
    {
        $this->authorize('delete', $venta);

        DB::transaction(function () use ($venta) {
            // Al anular la venta, el producto recupera su existencia
            $venta->producto()->increment('existencia');
            $venta->delete();
        });

        if ($venta->ticket) {
            Storage::disk(Venta::DISCO_TICKETS)->delete($venta->ticket);
        }

        Log::channel('ventas')->info('Venta eliminada', [
            'venta_id' => $venta->id,
            'usuario_id' => $request->user()->id,
            'ip' => $request->ip(),
        ]);

        return redirect()->route('ventas.index')->with('exito', 'Venta eliminada correctamente.');
    }
}