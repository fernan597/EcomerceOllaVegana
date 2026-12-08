<?php

namespace App\Observers;

use App\Models\Producto;
use App\Services\CatalogoCacheService;
use App\Services\ImageService;

class ProductoObserver
{
    public function __construct(
        protected CatalogoCacheService $cache,
        protected ImageService $images,
    ) {}

    public function updating(Producto $producto): void
    {
        if ($producto->isDirty('imagen')) {
            $anterior = $producto->getOriginal('imagen');
            if ($anterior && $anterior !== $producto->imagen) {
                $this->images->eliminarVariantes($anterior);
            }
        }
    }

    public function saved(Producto $producto): void
    {
        $this->cache->limpiar();
    }

    public function deleted(Producto $producto): void
    {
        $this->images->eliminarVariantes($producto->imagen);
        $this->cache->limpiar();
    }
}
