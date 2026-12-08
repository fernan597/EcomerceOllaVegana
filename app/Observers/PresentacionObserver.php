<?php

namespace App\Observers;

use App\Models\Presentacion;
use App\Services\CatalogoCacheService;

class PresentacionObserver
{
    public function __construct(
        protected CatalogoCacheService $cache,
    ) {}

    public function saved(Presentacion $presentacion): void
    {
        $this->cache->limpiar();
    }

    public function deleted(Presentacion $presentacion): void
    {
        $this->cache->limpiar();
    }
}
