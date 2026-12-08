<?php

namespace App\Observers;

use App\Models\Categoria;
use App\Services\CatalogoCacheService;
use App\Services\ImageService;

class CategoriaObserver
{
    public function __construct(
        protected CatalogoCacheService $cache,
        protected ImageService $images,
    ) {}

    public function updating(Categoria $categoria): void
    {
        if ($categoria->isDirty('imagen_respaldo')) {
            $anterior = $categoria->getOriginal('imagen_respaldo');
            if ($anterior && $anterior !== $categoria->imagen_respaldo) {
                $this->images->eliminarVariantes($anterior);
            }
        }
    }

    public function saved(Categoria $categoria): void
    {
        $this->cache->limpiar();
    }

    public function deleted(Categoria $categoria): void
    {
        $this->images->eliminarVariantes($categoria->imagen_respaldo);
        $this->cache->limpiar();
    }
}
