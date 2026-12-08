<?php

namespace App\Observers;

use App\Models\Configuracion;
use App\Services\CatalogoCacheService;

class ConfiguracionObserver
{
    public function __construct(
        protected CatalogoCacheService $cache,
    ) {}

    public function saved(Configuracion $configuracion): void
    {
        $this->cache->limpiar();
    }

    public function deleted(Configuracion $configuracion): void
    {
        $this->cache->limpiar();
    }
}
