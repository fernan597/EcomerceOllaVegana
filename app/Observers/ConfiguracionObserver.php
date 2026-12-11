<?php

namespace App\Observers;

use App\Models\Configuracion;
use App\Services\CatalogoCacheService;
use App\Services\ImageService;

class ConfiguracionObserver
{
    public function __construct(
        protected CatalogoCacheService $cache,
        protected ImageService $images,
    ) {}

    public function updating(Configuracion $configuracion): void
    {
        foreach (['carousel_imagen_1', 'carousel_imagen_2', 'carousel_imagen_3'] as $campo) {
            if ($configuracion->isDirty($campo)) {
                $anterior = $configuracion->getOriginal($campo);
                if ($anterior && $anterior !== $configuracion->{$campo}) {
                    $this->images->eliminarVariantes($anterior);
                }
            }
        }
    }

    public function saved(Configuracion $configuracion): void
    {
        $this->cache->limpiar();
    }

    public function deleted(Configuracion $configuracion): void
    {
        foreach (['carousel_imagen_1', 'carousel_imagen_2', 'carousel_imagen_3'] as $campo) {
            $this->images->eliminarVariantes($configuracion->{$campo});
        }
        $this->cache->limpiar();
    }
}
