<?php

namespace App\Services;

use App\Models\Categoria;
use App\Models\Configuracion;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;

class CatalogoCacheService
{
    public const CACHE_KEY = 'olla_vegana_catalogo_publico_v1';

    /**
     * Devuelve las categorías activas con sus productos y presentaciones precargados (sin N+1).
     *
     * @return Collection<int, Categoria>
     */
    public function obtenerCategoriasConProductos(): Collection
    {
        return Cache::rememberForever(self::CACHE_KEY, function (): Collection {
            return Categoria::query()
                ->activas()
                ->ordenado()
                ->with([
                    'productos' => function ($query): void {
                        $query->orderBy('orden')
                            ->orderBy('id')
                            ->with([
                                'categoria',
                                'presentaciones' => function ($presQuery): void {
                                    $presQuery->orderBy('orden')->orderBy('id');
                                },
                            ]);
                    },
                ])
                ->get();
        });
    }

    public function limpiar(): void
    {
        Cache::forget(self::CACHE_KEY);
        Configuracion::limpiarCache();
    }
}
