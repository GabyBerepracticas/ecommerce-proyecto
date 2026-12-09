<?php

namespace App\Providers;

use App\Models\Categoria;
use App\Models\Producto;
use App\Models\Usuario;
use App\Models\Venta;
use App\Policies\CategoriaPolicy;
use App\Policies\ProductoPolicy;
use App\Policies\UsuarioPolicy;
use App\Policies\VentaPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Policies (modelo => policy)
        Gate::policy(Usuario::class, UsuarioPolicy::class);
        Gate::policy(Producto::class, ProductoPolicy::class);
        Gate::policy(Categoria::class, CategoriaPolicy::class);
        Gate::policy(Venta::class, VentaPolicy::class);

        // En producción (Railway) todas las URLs deben ser https.
        if ($this->app->environment('production')) {
        URL::forceScheme('https');
}

        // Gates (habilidades que no pertenecen a un modelo concreto)
        Gate::define('gestionar-usuarios', fn (Usuario $usuario) => $usuario->esAdministrador());
        Gate::define('comprar-productos', fn (Usuario $usuario) => $usuario->esCliente());
        Gate::define('ver-dashboard-general', fn (Usuario $usuario) => $usuario->esAdministrador());
    }
}