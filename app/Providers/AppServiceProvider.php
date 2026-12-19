<?php

namespace App\Providers;

use App\Models\Categoria;
use App\Models\Configuracion;
use App\Models\Presentacion;
use App\Models\Producto;
use App\Observers\CategoriaObserver;
use App\Observers\ConfiguracionObserver;
use App\Observers\PresentacionObserver;
use App\Observers\ProductoObserver;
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
        if (
            str_starts_with((string) config('app.url'), 'https://')
            || request()->header('X-Forwarded-Proto') === 'https'
        ) {
            URL::forceScheme('https');
        }

        Categoria::observe(CategoriaObserver::class);
        Producto::observe(ProductoObserver::class);
        Presentacion::observe(PresentacionObserver::class);
        Configuracion::observe(ConfiguracionObserver::class);
    }
}
