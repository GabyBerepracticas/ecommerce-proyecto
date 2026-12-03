<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CategoriaController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InicioController;
use App\Http\Controllers\ProductoController;
use App\Http\Controllers\UsuarioController;
use App\Http\Controllers\VentaController;
use Illuminate\Support\Facades\Route;

// ---- Inicio público: catálogo navegable sin iniciar sesión ----
Route::get('/', InicioController::class)->name('inicio');

// ---- Login manual con 2FA (solo invitados) ----
Route::middleware('guest')->group(function () {
    // Paso 1: usuario/correo + contraseña
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.intentar');

    // Paso 2: código OTP enviado por correo (expira en 5 minutos)
    Route::get('/verificar-codigo', [AuthController::class, 'showVerificacion'])->name('verificacion');
    Route::post('/verificar-codigo', [AuthController::class, 'verificar'])->middleware('throttle:10,1')->name('verificacion.comprobar');
    Route::post('/verificar-codigo/reenviar', [AuthController::class, 'reenviar'])->middleware('throttle:3,1')->name('verificacion.reenviar');

    Route::get('/registro', [AuthController::class, 'showRegistro'])->name('registro');
    Route::post('/registro', [AuthController::class, 'registro'])->name('registro.guardar');
});

// ---- Rutas protegidas (la autorización fina la hacen las Policies) ----
// Importante: se registran ANTES que las públicas para que /productos/create
// no sea interpretado como /productos/{producto}.
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::resource('usuarios', UsuarioController::class)->parameters(['usuarios' => 'usuario']);
    Route::resource('productos', ProductoController::class)->parameters(['productos' => 'producto'])->except(['index', 'show']);
    Route::resource('categorias', CategoriaController::class)->parameters(['categorias' => 'categoria'])->except(['index', 'show']);

    // Ventas: ticket (disco privado) y validación por el gerente
    Route::get('ventas/{venta}/ticket', [VentaController::class, 'ticket'])->name('ventas.ticket');
    Route::post('ventas/{venta}/validar', [VentaController::class, 'validar'])->name('ventas.validar');
    Route::resource('ventas', VentaController::class)->parameters(['ventas' => 'venta'])->except(['edit', 'update']);
});

// ---- Consulta pública de productos y categorías (sin iniciar sesión) ----
Route::resource('productos', ProductoController::class)->parameters(['productos' => 'producto'])->only(['index', 'show']);
Route::resource('categorias', CategoriaController::class)->parameters(['categorias' => 'categoria'])->only(['index', 'show']);